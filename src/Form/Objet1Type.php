<?php

namespace App\Form;

use App\Entity\Objet;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class Objet1Type extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('Titre', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('Description', TextareaType::class, [
                'label' => 'Description',
            ])
            ->add('Categorie', ChoiceType::class, [
                'label' => 'Catégorie',
                'choices' => [
                    'Choisir une catégorie' => '',
                    'Outils' => 'Outils',
                    'Électroménager' => 'Electroménager',
                    'Mobilier' => 'Mobilier',
                    'Loisirs' => 'Loisirs',
                    'Autre' => 'Autre',
                ],
            ])
            ->add('Etat', ChoiceType::class, [
                'label' => 'État',
                'choices' => [
                    'Neuf' => 'Neuf',
                    'Utilisé - comme neuf' => 'Utilisé - comme neuf',
                    'Utilisé - bon état' => 'Utilisé - bon état',
                    'Utilisé - état moyen' => 'Utilisé - état moyen',
                    'Utilisé - à réparer' => 'Utilisé - à réparer',
                ],
            ])
            ->add('Type', TextType::class, [
                'label' => 'Type',
            ])
            ->add('Image', FileType::class, [
                'label' => 'Image',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez télécharger une image valide (JPEG, PNG, GIF ou WebP)',
                    ])
                ],
            ])
            ->add('MontantLocation', NumberType::class, [
                'label' => 'Montant de location',
                'required' => false,
                'scale' => 2,
            ])
            ->add('UniteLocation', ChoiceType::class, [
                'label' => 'Unité de location',
                'choices' => [
                    'Choisir une unité' => '',
                    'Par heure' => 'heure',
                    'Par jour' => 'jour',
                    'Par semaine' => 'semaine',
                    'Par mois' => 'mois',
                    'Par an' => 'an',
                ],
                'required' => false,
            ])
            ->add('Statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'En attente' => 'En attente',
                    'Disponible' => 'Disponible',
                    'Indisponible' => 'Indisponible',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Objet::class,
        ]);
    }
}
