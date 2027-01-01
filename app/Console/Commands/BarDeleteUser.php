<?php

declare(strict_types=1);

namespace Kami\Cocktail\Console\Commands;

use Throwable;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\User;
use Illuminate\Console\Command;
use Kami\Cocktail\Models\Image;
use BarAssistant\Domain\Bar\BarId;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use BarAssistant\Domain\User\UserId;
use Kami\Cocktail\Models\Ingredient;
use BarAssistant\Domain\DomainEventDispatcher;
use BarAssistant\Domain\Bar\Event\MemberRemoved;

#[\Illuminate\Console\Attributes\Description('Delete user and all his data')]
#[\Illuminate\Console\Attributes\Signature('bar:delete-user {email}')]
class BarDeleteUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $userEmail = $this->argument('email');

        try {
            $user = User::where('email', $userEmail)->firstOrFail();
        } catch (Throwable $e) {
            $this->output->error('User not found!');

            return Command::FAILURE;
        }

        $this->comment('Found user:');
        $this->comment('ID: ' . $user->id);
        $this->comment('Name: ' . $user->name);
        $this->comment('Email: ' . $user->email);
        $this->comment('Total bars user belongs to: ' . $user->memberships->count());
        $this->comment('Total bars user created: ' . $user->ownedBars->count());
        $this->newLine();
        $this->alert('Please note, this will delete all cocktails, ingredients and bars that this user created!');

        $delete = $this->confirm('Are you sure you want to delete this user?');

        if ($delete) {
            $membershipBarIds = $user->memberships()->pluck('bar_id');

            DB::beginTransaction();
            try {
                $ingredients = Ingredient::where('created_user_id', $user->id)->get();
                foreach ($ingredients as $ing) {
                    $ing->delete();
                }

                $cocktails = Cocktail::where('created_user_id', $user->id)->get();
                foreach ($cocktails as $cocktail) {
                    $cocktail->delete();
                }

                $images = Image::where('created_user_id', $user->id)->get();
                foreach ($images as $image) {
                    $image->delete();
                }

                $bars = Bar::where('created_user_id', $user->id)->get();
                foreach ($bars as $bar) {
                    $bar->delete();
                }

                if (config('bar-assistant.enable_billing') && $user->subscription()) {
                    $user->subscription()->cancel();
                }

                $user->delete();
            } catch (Throwable $e) {
                DB::rollBack();

                throw $e;
            }
            DB::commit();

            // Publish member removal events after the user is deleted so that
            // bars can revoke access granted to the deleted user
            foreach ($membershipBarIds as $barId) {
                DomainEventDispatcher::instance()->publish(new MemberRemoved(
                    new BarId((int) $barId),
                    new UserId((int) $user->id),
                ));
            }

            $this->output->success('User deleted successfully!');

            return Command::SUCCESS;
        }

        return Command::FAILURE;
    }
}
