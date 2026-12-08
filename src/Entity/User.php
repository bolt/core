<?php

declare(strict_types=1);

namespace Bolt\Entity;

use Bolt\Common\Json;
use Bolt\Enum\UserStatus;
use Bolt\Repository\UserRepository;
use Cocur\Slugify\Slugify;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Deprecated;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Serializable;
use Stringable;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity('email', message: 'user.duplicate_email', groups: ['add_user', 'edit_user', 'edit_user_without_pw'])]
#[UniqueEntity('username', message: 'user.duplicate_username', groups: ['add_user', 'edit_user', 'edit_user_without_pw'])]
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User implements UserInterface, Serializable, PasswordAuthenticatedUserInterface, Stringable
{
    #[Groups('get_user')]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[Assert\NotBlank(message: 'user.not_valid_display_name', normalizer: 'trim', groups: ['add_user', 'edit_user', 'edit_user_without_pw'])]
    #[Assert\Length(min: 2, max: 50, minMessage: 'user.not_valid_display_name', groups: ['add_user', 'edit_user', 'edit_user_without_pw'])]
    #[Groups(['get_content', 'get_user'])]
    #[ORM\Column(type: Types::STRING)]
    private string $displayName = '';

    #[Assert\NotBlank(normalizer: 'trim', groups: ['add_user'])]
    #[Assert\Length(min: 2, max: 50, groups: ['add_user'])]
    #[Assert\Regex(pattern: '/^[a-z0-9_]+$/', message: 'user.username_invalid_characters', groups: ['add_user'])]
    #[Groups('get_user')]
    #[ORM\Column(type: Types::STRING, length: 191, unique: true)]
    private string $username = '';

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Email(message: 'user.not_valid_email', groups: ['add_user', 'edit_user', 'edit_user_without_pw'])]
    #[Groups('get_user')]
    #[ORM\Column(type: Types::STRING, length: 191, unique: true)]
    private string $email = '';

    #[ORM\Column(type: Types::STRING, length: 191)]
    private string $password;

    #[Assert\Length(min: 6, minMessage: 'user.not_valid_password', groups: ['add_user', 'edit_user'])]
    private ?string $plainPassword = null;

    #[Groups('get_user')]
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[Groups('get_user')]
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $lastseenAt = null;

    #[ORM\Column(type: Types::STRING, length: 100, nullable: true)]
    private ?string $lastIp = null;

    #[Groups('get_user')]
    #[ORM\Column(type: Types::STRING, length: 191, nullable: true)]
    private ?string $locale = null;

    #[ORM\Column(type: Types::STRING, length: 191, nullable: true)]
    private ?string $backendTheme = null;

    #[ORM\Column(type: Types::STRING, length: 30, options: ['default' => 'enabled'])]
    private string $status = UserStatus::ENABLED;

    /** @var Collection<int, UserAuthToken> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserAuthToken::class, cascade: ['persist', 'remove'], fetch: 'EAGER', orphanRemoval: true, indexBy: 'id')]
    private Collection $userAuthTokens;

    #[ORM\Column(type: Types::STRING, length: 250, nullable: true)]
    private ?string $avatar = null;

    #[ORM\Column(type: Types::STRING, length: 1024, nullable: true)]
    private ?string $about = null;

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setDisplayName(string $displayName): void
    {
        $this->displayName = $displayName;
    }

    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    public function __toString(): string
    {
        return $this->getdisplayName();
    }

    #[Deprecated]
    public function getUsername(): string
    {
        trigger_deprecation('bolt/core', '6.0', '"%s()" has been deprecated, use "getUserIdentifier()" instead.', __METHOD__);

        return $this->getUserIdentifier();
    }

    public function getUserIdentifier(): string
    {
        return $this->username;
    }

    public function setUsername(?string $username): void
    {
        $slugify = new Slugify(['separator' => '_']);
        $cleanUsername = $slugify->slugify($username);
        $this->username = $cleanUsername;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(?string $email): void
    {
        $this->email = $email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): self
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    /**
     * Returns the roles or permissions granted to the user for security.
     */
    public function getRoles(): array
    {
        $roles = $this->roles;

        // guarantees that a user always has at least one role for security
        if (empty($roles)) {
            $roles[] = 'ROLE_USER';
        }

        return array_unique($roles);
    }

    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    /**
     * Returns the salt that was originally used to encode the password.
     *
     * {@inheritdoc}
     */
    public function getSalt(): ?string
    {
        // See "Do you need to use a Salt?" at https://symfony.com/doc/current/cookbook/security/entity_provider.html
        // we're using bcrypt in security.yml to encode the password, so
        // the salt value is built-in and you don't have to generate one

        return null;
    }

    /**
     * Removes sensitive data from the user.
     *
     * {@inheritdoc}
     */
    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    /**
     * {@inheritdoc}
     */
    public function serialize(): string
    {
        return serialize($this->__serialize());
    }

    public function __serialize(): array
    {
        return [$this->id, $this->username, $this->password];
    }

    /**
     * {@inheritdoc}
     */
    public function unserialize($serialized): void
    {
        $this->__unserialize(unserialize($serialized, ['allowed_classes' => false]));
    }

    public function __unserialize(array $data): void
    {
        // add $this->salt too if you don't use Bcrypt or Argon2i
        [$this->id, $this->username, $this->password] = $data;
    }

    public function getLastseenAt(): ?DateTimeInterface
    {
        return $this->lastseenAt !== null ? DateTime::createFromImmutable($this->lastseenAt) : null;
    }

    public function setLastseenAt(DateTimeInterface $lastseenAt): self
    {
        $this->lastseenAt = DateTimeImmutable::createFromInterface($lastseenAt);

        return $this;
    }

    public function getLastIp(): ?string
    {
        return $this->lastIp;
    }

    public function setLastIp(?string $lastIp): self
    {
        $this->lastIp = $lastIp;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): self
    {
        $this->locale = Json::findScalar($locale);

        return $this;
    }

    public function getBackendTheme(): ?string
    {
        return $this->backendTheme;
    }

    public function setBackendTheme(?string $backendTheme): self
    {
        $this->backendTheme = $backendTheme;

        return $this;
    }

    public function getUserAuthTokens(): array
    {
        return $this->userAuthTokens->toArray();
    }

    public function setUserAuthToken(UserAuthToken $userAuthToken): self
    {
        if ($userAuthToken->getUser() !== $this) {
            $userAuthToken->setUser($this);
        }

        $this->userAuthTokens[] = $userAuthToken;

        return $this;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    public function isNewUser(): bool
    {
        return $this->id === null;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): void
    {
        $this->avatar = $avatar;
    }

    public function getAbout(): ?string
    {
        return $this->about;
    }

    public function setAbout(?string $about): void
    {
        $this->about = $about;
    }
}
