<?php

namespace App\Entity;

use App\Repository\ObjetRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ObjetRepository::class)]
class Objet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire')]
    #[Assert\Length(min: 3, max: 255, minMessage: 'Le titre doit contenir au moins {{ limit }} caractères', maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères')]
    private ?string $Titre = null;

    #[ORM\Column(length: 255)]
    private ?string $Description = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'La catégorie est obligatoire')]
    #[Assert\Choice(choices: ['Outils', 'Electroménager', 'Mobilier', 'Loisirs', 'Autre'], message: 'Veuillez sélectionner une catégorie valide')]
    private ?string $Categorie = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'L\'état est obligatoire')]
    #[Assert\Choice(choices: ['Neuf', 'Utilisé - comme neuf', 'Utilisé - bon état', 'Utilisé - état moyen', 'Utilisé - à réparer'], message: 'Veuillez sélectionner un état valide')]
    private ?string $Etat = null;

    #[ORM\Column(length: 255)]
    private ?string $Type = null;

    #[ORM\Column(length: 255)]
    private ?string $Image = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire')]
    #[Assert\Choice(choices: ['En attente', 'Disponible', 'Indisponible'], message: 'Veuillez sélectionner un statut valide')]
    private ?string $Statut = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $DatePublication = null;

    #[ORM\Column]
    private ?int $ProprietaireId = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'Le montant doit être supérieur ou égal à 0')]
    private ?string $MontantLocation = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(choices: ['heure', 'jour', 'semaine', 'mois', 'an'], message: 'Veuillez sélectionner une unité valide')]
    private ?string $UniteLocation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->Titre;
    }

    public function setTitre(string $Titre): static
    {
        $this->Titre = $Titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->Description;
    }

    public function setDescription(string $Description): static
    {
        $this->Description = $Description;

        return $this;
    }

    public function getCategorie(): ?string
    {
        return $this->Categorie;
    }

    public function setCategorie(string $Categorie): static
    {
        $this->Categorie = $Categorie;

        return $this;
    }

    public function getEtat(): ?string
    {
        return $this->Etat;
    }

    public function setEtat(string $Etat): static
    {
        $this->Etat = $Etat;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->Type;
    }

    public function setType(string $Type): static
    {
        $this->Type = $Type;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->Image;
    }

    public function setImage(string $Image): static
    {
        $this->Image = $Image;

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

    public function getDatePublication(): ?\DateTime
    {
        return $this->DatePublication;
    }

    public function setDatePublication(\DateTime $DatePublication): static
    {
        $this->DatePublication = $DatePublication;

        return $this;
    }

    public function getProprietaireId(): ?int
    {
        return $this->ProprietaireId;
    }

    public function setProprietaireId(int $ProprietaireId): static
    {
        $this->ProprietaireId = $ProprietaireId;

        return $this;
    }

    public function getMontantLocation(): ?string
    {
        return $this->MontantLocation;
    }

    public function setMontantLocation(?string $MontantLocation): static
    {
        $this->MontantLocation = $MontantLocation;

        return $this;
    }

    public function getUniteLocation(): ?string
    {
        return $this->UniteLocation;
    }

    public function setUniteLocation(?string $UniteLocation): static
    {
        $this->UniteLocation = $UniteLocation;

        return $this;
    }
}
