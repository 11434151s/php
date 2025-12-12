<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Objet::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'L\'objet est obligatoire')]
    private ?Objet $objet = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'La date de début est obligatoire')]
    private ?\DateTime $DateDebut = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Assert\NotNull(message: 'L\'heure de début est obligatoire')]
    private ?\DateTime $HeureDebut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'La date de fin est obligatoire')]
    #[Assert\Expression(
        "this.getDateDebut() and this.getDateFin() and this.getDateDebut().getTimestamp() < this.getDateFin().getTimestamp()",
        message: "La date de début doit être inférieure à la date de fin"
    )]
    private ?\DateTime $DateFin = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Assert\NotNull(message: 'L\'heure de fin est obligatoire')]
    private ?\DateTime $HeureFin = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire')]
    #[Assert\Choice(choices: ['En attente'], message: 'Veuillez sélectionner un statut valide')]
    private ?string $Statut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'La date de réservation est obligatoire')]
    private ?\DateTime $DateReservation = null;

    #[ORM\OneToMany(targetEntity: Paiement::class, mappedBy: 'reservation', cascade: ['persist', 'remove'])]
    private $paiements;

    public function __construct()
    {
        $this->paiements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getObjet(): ?Objet
    {
        return $this->objet;
    }

    public function setObjet(?Objet $objet): static
    {
        $this->objet = $objet;
        return $this;
    }

    public function getDateDebut(): ?\DateTime
    {
        return $this->DateDebut;
    }

    public function setDateDebut(?\DateTime $DateDebut): static
    {
        $this->DateDebut = $DateDebut;
        return $this;
    }

    public function getDateFin(): ?\DateTime
    {
        return $this->DateFin;
    }

    public function setDateFin(?\DateTime $DateFin): static
    {
        $this->DateFin = $DateFin;
        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->Statut;
    }

    public function setStatut(string $Statut): static
    {
        $this->Statut = $Statut;
        return $this;
    }

    public function getDateReservation(): ?\DateTime
    {
        return $this->DateReservation;
    }

    public function setDateReservation(\DateTime $DateReservation): static
    {
        $this->DateReservation = $DateReservation;
        return $this;
    }

    public function getHeureDebut(): ?\DateTime
    {
        return $this->HeureDebut;
    }

    public function setHeureDebut(?\DateTime $HeureDebut): static
    {
        $this->HeureDebut = $HeureDebut;
        return $this;
    }

    public function getHeureFin(): ?\DateTime
    {
        return $this->HeureFin;
    }

    public function setHeureFin(?\DateTime $HeureFin): static
    {
        $this->HeureFin = $HeureFin;
        return $this;
    }

    /**
     * @return Collection<int, Paiement>
     */
    public function getPaiements(): Collection
    {
        return $this->paiements;
    }

    public function addPaiement(Paiement $paiement): static
    {
        if (!$this->paiements->contains($paiement)) {
            $this->paiements->add($paiement);
            $paiement->setReservation($this);
        }
        return $this;
    }

    public function removePaiement(Paiement $paiement): static
    {
        if ($this->paiements->removeElement($paiement)) {
            if ($paiement->getReservation() === $this) {
                $paiement->setReservation(null);
            }
        }
        return $this;
    }
}
