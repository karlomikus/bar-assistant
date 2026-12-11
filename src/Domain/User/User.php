<?php

declare(strict_types=1);

namespace BarAssistant\Domain\User;

use DomainException;
use DateTimeImmutable;
use SensitiveParameter;
use BarAssistant\Domain\Identity;
use BarAssistant\Domain\DomainEventDispatcher;
use BarAssistant\Domain\Common\RecordTimestamps;
use BarAssistant\Domain\User\Event\UserProfileUpdated;

final class User implements Identity
{
    public const string ANONYMIZED_NAME = 'Deleted User';
    public const string ANONYMIZED_PASSWORD = 'deleted';

    private ?UserId $id = null;

    private function __construct(
        private UserName $name,
        #[SensitiveParameter]
        private UserEmail $email,
        #[SensitiveParameter]
        private string $passwordHash,
        private ?DateTimeImmutable $emailVerifiedAt,
        private UserSettings $settings,
        private RecordTimestamps $timestamps,
    ) {
    }

    public static function create(
        UserName $name,
        #[SensitiveParameter]
        UserEmail $email,
        #[SensitiveParameter]
        string $passwordHash,
        ?UserSettings $settings = null,
    ): self {
        return new self(
            name: $name,
            email: $email,
            passwordHash: $passwordHash,
            emailVerifiedAt: null,
            settings: $settings ?? UserSettings::default(),
            timestamps: RecordTimestamps::createdNow(),
        );
    }

    /**
     * @internal Used by the repository adapter when hydrating from persistence
     */
    public static function fromPersistence(
        UserId $id,
        UserName $name,
        #[SensitiveParameter]
        UserEmail $email,
        #[SensitiveParameter]
        string $passwordHash,
        ?DateTimeImmutable $emailVerifiedAt,
        UserSettings $settings,
        RecordTimestamps $timestamps,
    ): self {
        $user = new self(
            name: $name,
            email: $email,
            passwordHash: $passwordHash,
            emailVerifiedAt: $emailVerifiedAt,
            settings: $settings,
            timestamps: $timestamps,
        );
        $user->id = $id;

        return $user;
    }

    public function getId(): ?UserId
    {
        return $this->id;
    }

    public function setId(UserId $id): self
    {
        if ($this->isTransient() === false) {
            throw new DomainException('Cannot change the ID of an existing user');
        }

        $this->id = $id;

        return $this;
    }

    public function isTransient(): bool
    {
        return $this->id === null;
    }

    public function getName(): UserName
    {
        return $this->name;
    }

    public function getEmail(): UserEmail
    {
        return $this->email;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function getEmailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function getSettings(): UserSettings
    {
        return $this->settings;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->timestamps->getCreatedAt();
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->timestamps->getUpdatedAt();
    }

    public function changeName(UserName $name): self
    {
        $this->name = $name;
        $this->timestamps = $this->timestamps->updatedNow();

        return $this;
    }

    public function changeEmail(UserEmail $email, bool $confirmAccount = false): self
    {
        $oldEmail = $this->email;
        $this->email = $email;

        // Only the owner of a mailbox can confirm it, so a changed address
        // must go through confirmation again before it can be trusted
        if (!$oldEmail->equals($email)) {
            $this->emailVerifiedAt = $confirmAccount ? new DateTimeImmutable() : null;
        }

        $this->timestamps = $this->timestamps->updatedNow();

        $userId = $this->getId();
        if ($userId === null) {
            throw new DomainException('User ID must be set before publishing events');
        }

        DomainEventDispatcher::instance()->publish(new UserProfileUpdated(
            userId: $userId,
            oldName: $this->name,
            newName: $this->name,
            oldEmail: $oldEmail,
            newEmail: $email,
        ));

        return $this;
    }

    public function changePassword(#[SensitiveParameter] string $passwordHash): self
    {
        $this->passwordHash = $passwordHash;
        $this->timestamps = $this->timestamps->updatedNow();

        return $this;
    }

    public function verifyEmail(): self
    {
        $this->emailVerifiedAt = new DateTimeImmutable();

        return $this;
    }

    public function updateSettings(UserSettings $settings): self
    {
        $this->settings = $settings;
        $this->timestamps = $this->timestamps->updatedNow();

        return $this;
    }

    public function makeAnonymous(): self
    {
        if ($this->isTransient()) {
            throw new DomainException('Cannot anonymize a transient user');
        }

        $this->name = UserName::fromString(self::ANONYMIZED_NAME);
        $this->email = UserEmail::deletedAddress();
        $this->emailVerifiedAt = null;
        $this->passwordHash = self::ANONYMIZED_PASSWORD;
        $this->timestamps = $this->timestamps->updatedNow();

        return $this;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function isAnonymous(): bool
    {
        return $this->name->toString() === self::ANONYMIZED_NAME
            && str_starts_with($this->email->toString(), UserEmail::DELETED_PREFIX)
            && $this->passwordHash === self::ANONYMIZED_PASSWORD;
    }
}
