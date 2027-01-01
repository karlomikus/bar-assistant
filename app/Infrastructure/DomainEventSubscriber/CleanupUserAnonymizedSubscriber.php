<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure\DomainEventSubscriber;

use Kami\Cocktail\Models\User;
use BarAssistant\Domain\Bar\BarId;
use Illuminate\Support\Facades\DB;
use BarAssistant\Domain\User\UserId;
use Illuminate\Support\Facades\Mail;
use Kami\Cocktail\Mail\AccountDeleted;
use BarAssistant\Domain\Event\DomainEvent;
use BarAssistant\Domain\DomainEventDispatcher;
use BarAssistant\Domain\Event\EventSubscriber;
use BarAssistant\Domain\Bar\Event\MemberRemoved;
use BarAssistant\Domain\User\Event\UserAnonymized;

final class CleanupUserAnonymizedSubscriber implements EventSubscriber
{
    public function handle(DomainEvent $event): void
    {
        if (!$event instanceof UserAnonymized) {
            return;
        }

        $user = User::find($event->userId);
        if ($user !== null) {
            $user->subscription()?->cancelNow();
            $user->tokens()->delete();

            // Publish member removal events before the memberships are deleted so that
            // bars can revoke access granted to the anonymized user
            $membershipBarIds = $user->memberships()->pluck('bar_id');
            $user->memberships()->delete();
            foreach ($membershipBarIds as $barId) {
                DomainEventDispatcher::instance()->publish(new MemberRemoved(
                    new BarId((int) $barId),
                    new UserId($user->id),
                ));
            }

            $user->oauthCredentials()->delete();
            $user->deactivateBars();

            $passwordResetTable = (string) config('auth.passwords.users.table', 'password_resets');
            DB::table($passwordResetTable)->where('email', $event->originalEmail)->delete();

            Mail::to($event->originalEmail)->queue(new AccountDeleted()->afterCommit());
        }
    }

    public function subscribedTo(): array
    {
        return ['userAnonymized'];
    }
}
