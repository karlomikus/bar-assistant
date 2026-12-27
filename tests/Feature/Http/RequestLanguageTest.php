<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\User;
use Kami\Cocktail\Mail\TestEmail;
use Illuminate\Support\Facades\Lang;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Mail\PasswordReset;
use Kami\Cocktail\Mail\AccountDeleted;
use Kami\Cocktail\Mail\ConfirmAccount;
use Kami\Cocktail\Mail\UserSubscribed;
use Kami\Cocktail\Mail\PasswordChanged;
use Kami\Cocktail\Mail\SubscriptionChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class RequestLanguageTest extends TestCase
{
    use RefreshDatabase;

    private const array CHINESE = ['Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.5'];

    public static function supportedLocales(): iterable
    {
        foreach (['cs-CZ', 'de-DE', 'fi-FI', 'fr-FR', 'hr-HR', 'it-IT', 'nl-NL', 'pl-PL', 'sv-SE'] as $tag) {
            yield $tag => [$tag, substr($tag, 0, 2)];
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('supportedLocales')]
    public function test_salt_rim_languages_localize_form_and_login_errors(string $tag, string $language): void
    {
        $headers = ['Accept-Language' => $tag];
        $response = $this->postJson('/api/auth/register', ['email' => 'invalid'], $headers)
            ->assertUnprocessable()
            ->assertHeader('Content-Language', $language)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->assertNotSame('The name field is required.', $response->json('errors.name.0'));
        $this->assertStringNotContainsString(':attribute', strtolower($response->json('message')));

        $this->postJson('/api/auth/login', ['email' => fake()->safeEmail(), 'password' => fake()->password()], $headers)
            ->assertBadRequest()
            ->assertJsonPath('message', Lang::get('Unable to authenticate. Check your login credentials and try again.', [], $language));
    }

    public function test_localized_mail_content_and_reset_link_do_not_depend_on_account_confirmation(): void
    {
        config(['bar-assistant.mail_reset_url' => 'http://localhost/reset-password?token=[token]', 'bar-assistant.mail_confirm_url' => null]);
        app()->setLocale('zh_CN');
        $reset = new PasswordReset('sample');
        $this->assertSame('http://localhost/reset-password?token=sample', $reset->token);
        $this->assertSame('Bar Assistant · 重置密码', $reset->envelope()->subject);
        $reset->assertSeeInHtml('重置密码')->assertSeeInHtml($reset->token);
        config(['bar-assistant.mail_confirm_url' => 'http://localhost/bar/api/auth/verify/[id]/[hash]']);
        $confirm = new ConfirmAccount(18, 'sample');
        $confirm->assertSeeInHtml('验证邮箱')->assertSeeInHtml('http://localhost/bar/api/auth/verify/18/sample');
        (new PasswordChanged())->assertSeeInHtml('密码已修改');
        (new AccountDeleted())->assertSeeInHtml('账号已注销');
        (new TestEmail())->assertSeeInHtml('测试邮件');
        (new UserSubscribed())->assertSeeInHtml('订阅方案');
        (new SubscriptionChanged('pause'))->assertSeeInHtml('暂停');
        app()->setLocale('en');
        (new PasswordReset('sample'))->assertSeeInHtml('Reset your password');
        $this->assertSame('zh_CN', $reset->locale);
    }

    public function test_register_validation_is_localized_per_request_and_english_stays_available(): void
    {
        $email = User::factory()->create()->email;
        $payload = ['email' => $email, 'password' => '短'];
        $this->postJson('/api/auth/register', $payload, self::CHINESE)
            ->assertUnprocessable()
            ->assertHeader('Content-Language', 'zh-CN')
            ->assertJsonPath('errors.email.0', '此电子邮箱已注册，请登录或重置密码。')
            ->assertJsonPath('errors.name.0', '请填写名称。')
            ->assertJsonPath('errors.password.0', '密码至少需要 5 个字符。')
            ->assertJsonPath('message', '此电子邮箱已注册，请登录或重置密码。 （另有 2 处错误）');

        $this->postJson('/api/auth/register', $payload, ['Accept-Language' => 'en-US,zh-CN;q=0.4'])
            ->assertUnprocessable()->assertHeader('Content-Language', 'en')
            ->assertJsonPath('errors.email.0', 'The email has already been taken.');
        $this->postJson('/api/auth/register', ['email' => 'invalid'])
            ->assertUnprocessable()->assertJsonPath('errors.name.0', 'The name field is required.');
    }

    public function test_login_and_disabled_registration_errors_follow_the_selected_language(): void
    {
        $payload = ['email' => fake()->safeEmail(), 'password' => fake()->password()];
        $this->postJson('/api/auth/login', ['email' => 'broken'], ['Accept-Language' => 'zh-Hans-CN'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', '请填写有效的「电子邮箱」地址。')
            ->assertJsonPath('errors.password.0', '请输入密码。')
            ->assertJsonPath('message', '请填写有效的「电子邮箱」地址。 （另有 1 处错误）');
        $this->postJson('/api/auth/login', $payload, self::CHINESE)
            ->assertBadRequest()->assertJsonPath('message', '登录失败，请检查邮箱和密码后重试。');
        config(['bar-assistant.enable_password_login' => false, 'bar-assistant.allow_registration' => false]);
        $this->postJson('/api/auth/login', $payload, self::CHINESE)
            ->assertBadRequest()->assertJsonPath('message', '此服务器已停用密码登录，请使用其他登录方式。');
        $this->postJson('/api/auth/register', $payload + ['name' => '访客'], self::CHINESE)
            ->assertNotFound()->assertJsonPath('message', '此服务器已关闭注册。');
        $this->postJson('/api/auth/login', $payload)
            ->assertBadRequest()->assertJsonPath('message', 'Password login is disabled.');
    }

    public function test_authentication_and_api_errors_do_not_expose_resource_details(): void
    {
        $this->getJson('/api/cocktails', self::CHINESE)
            ->assertUnauthorized()->assertJsonPath('message', '登录会话已过期，请重新登录。');
        $this->deleteJson('/api/auth/login', [], self::CHINESE)
            ->assertStatus(405)->assertJsonPath('message', '此操作不支持该请求方式。');
        $this->getJson('/api/unknown', self::CHINESE)
            ->assertNotFound()->assertJsonPath('message', '未找到所请求的接口。');
    }

    public function test_strength_and_shopping_quantity_are_validated_before_domain_objects_are_created(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user)->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);
        $name = '青柠汁';
        $this->postJson('/api/ingredients', ['name' => $name, 'strength' => 130], self::CHINESE)
            ->assertUnprocessable()->assertJsonPath('errors.strength.0', '「酒精度」须在 0 到 100 之间。');
        $this->assertDatabaseMissing('ingredients', ['name' => $name]);
        $this->postJson('/api/ingredients', ['name' => $name, 'strength' => 0])->assertCreated();
        $ingredient = Ingredient::whereName($name)->sole();
        $url = '/api/ingredients/' . $ingredient->id;
        $this->putJson($url, ['name' => $name, 'strength' => -0.1], ['Accept-Language' => 'en-US'])
            ->assertUnprocessable()->assertJsonPath('errors.strength.0', 'The strength field must be between 0 and 100.');
        $this->putJson($url, ['name' => $name, 'strength' => 100])->assertNoContent();
        $this->postJson('/api/members/' . $membership->user_id . '/shopping-list/batch-store', [
            'ingredients' => [['id' => $ingredient->id, 'quantity' => 0]],
        ], self::CHINESE)->assertUnprocessable()->assertJsonValidationErrors('ingredients.0.quantity');
    }

    public function test_nested_ingredient_names_and_custom_rule_errors_are_readable(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);
        $response = $this->postJson('/api/cocktails', [
            'name' => '试调', 'author' => 'a|b', 'instructions' => '直调',
            'ingredients' => [['amount' => '一份']],
        ], self::CHINESE + ['Bar-Assistant-Bar-Id' => (string) $membership->bar_id])->assertUnprocessable();
        $errors = $response->json('errors');
        $this->assertSame('请为第 1 项选择原料。', $errors['ingredients.0.ingredient_id'][0]);
        $this->assertSame('「第 1 项的用量」必须为数字。', $errors['ingredients.0.amount'][0]);
        $this->assertSame('请填写「第 1 项的单位」。', $errors['ingredients.0.units'][0]);
        $this->assertSame('「作者」不能包含筛选条件分隔符“|”。', $errors['author'][0]);
    }

    public function test_chinese_validation_translations_cover_the_framework_keys_and_parameters(): void
    {
        $en = Lang::get('validation', [], 'en');
        $zh = Lang::get('validation', [], 'zh_CN');
        unset($en['custom'], $en['attributes']);
        foreach (\Illuminate\Support\Arr::dot($en) as $key => $message) {
            $translation = data_get($zh, $key);
            $this->assertIsString($translation, $key);
            $this->assertMatchesRegularExpression('/\p{Han}/u', $translation, $key);
            preg_match_all('/:[a-z_]+/', $message, $expected);
            preg_match_all('/:[a-z_]+/', $translation, $translated);
            $this->assertEqualsCanonicalizing($expected[0], $translated[0], $key);
        }
    }
}
