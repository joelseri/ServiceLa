<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'booking', indexes: [
    new ORM\Index(name: 'idx_booking_status', columns: ['status']),
    new ORM\Index(name: 'idx_booking_created_at', columns: ['created_at'])
])]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotNull]
    private DateTimeImmutable $date;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotNull]
    private DateTimeImmutable $time;

    #[ORM\Column(type: 'string')]
    #[Assert\Choice(choices: ['pending','confirmed','completed','cancelled'])]
    private string $status;

    #[ORM\Column(type: 'integer', nullable: true)]
    #[Assert\Range(min: 0)]
    private ?int $price = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: Provider::class, inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private Provider $provider;

    #[ORM\ManyToOne(targetEntity: Client::class, inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private Client $client;

    #[ORM\OneToOne(targetEntity: Negotiation::class, mappedBy: 'booking')]
    private ?Negotiation $negotiation = null;

    #[ORM\OneToMany(targetEntity: Log::class, mappedBy: 'booking')]
    private Collection $logs;

    #[ORM\OneToOne(targetEntity: Rating::class, mappedBy: 'booking', cascade: ['persist', 'remove'])]
    private ?Rating $rating = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
        $this->logs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(DateTimeImmutable $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getTime(): DateTimeImmutable
    {
        return $this->time;
    }

    public function setTime(DateTimeImmutable $time): self
    {
        $this->time = $time;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(?int $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getProvider(): Provider
    {
        return $this->provider;
    }

    public function setProvider(Provider $provider): self
    {
        $this->provider = $provider;

        return $this;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function setClient(Client $client): self
    {
        $this->client = $client;

        return $this;
    }

    public function getNegotiation(): ?Negotiation
    {
        return $this->negotiation;
    }

    public function setNegotiation(?Negotiation $negotiation): self
    {
        // unset the owning side of the relation if necessary
        if ($negotiation === null && $this->negotiation !== null) {
            $this->negotiation->setBooking(null);
        }

        // set the owning side of the relation if necessary
        if ($negotiation !== null && $negotiation->getBooking() !== $this) {
            $negotiation->setBooking($this);
        }

        $this->negotiation = $negotiation;

        return $this;
    }

    /**
     * @return Collection<int, Log>
     */
    public function getLogs(): Collection
    {
        return $this->logs;
    }

    public function addLog(Log $log): self
    {
        if (!$this->logs->contains($log)) {
            $this->logs->add($log);
            $log->setBooking($this);
        }

        return $this;
    }

    public function removeLog(Log $log): self
    {
        if ($this->logs->removeElement($log)) {
            // set the owning side to null (unless already changed)
            if ($log->getBooking() === $this) {
                $log->setBooking(null);
            }
        }

        return $this;
    }

    public function getRating(): ?Rating
    {
        return $this->rating;
    }

    public function setRating(?Rating $rating): self
    {
        // unset the owning side of the relation if necessary
        if ($rating === null && $this->rating !== null) {
            $this->rating->setBooking(null);
        }

        // set the owning side of the relation if necessary
        if ($rating !== null && $rating->getBooking() !== $this) {
            $rating->setBooking($this);
        }

        $this->rating = $rating;

        return $this;
    }
}