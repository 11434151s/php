<?php

namespace App\Form;

use App\Entity\Paiement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class PaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('typePaiement', ChoiceType::class, [
                'label' => 'Type de paiement',
                'choices' => [
                    'Carte bancaire' => 'carte',
                    'Espèces' => 'especes',
                ],
                'expanded' => true,
                'multiple' => false,
                'attr' => ['class' => 'payment-type-radio'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Veuillez sélectionner un type de paiement'),
                ],
            ])
            ->add('numeroCarte', TextType::class, [
                'label' => 'Numéro de carte',
                'required' => false,
                'mapped' => false,
                'attr' => ['placeholder' => '1234 1234 1234 1234', 'class' => 'payment-field payment-field-carte', 'maxlength' => 19],
            ])
            ->add('dateExpiration', TextType::class, [
                'label' => 'Date d\'expiration (MM/AA)',
                'required' => false,
                'mapped' => false,
                'attr' => ['placeholder' => 'MM/AA', 'class' => 'payment-field payment-field-carte', 'maxlength' => 5],
            ])
            ->add('cvc', TextType::class, [
                'label' => 'CVC',
                'required' => false,
                'mapped' => false,
                'attr' => ['placeholder' => '123', 'class' => 'payment-field payment-field-carte', 'maxlength' => 4],
            ])
            ->add('nomTitulaire', TextType::class, [
                'label' => 'Nom du titulaire de la carte',
                'required' => false,
                'mapped' => false,
                'attr' => ['placeholder' => 'Nom complet', 'class' => 'payment-field payment-field-carte'],
            ])
            ->add('pays', TextType::class, [
                'label' => 'Pays ou région',
                'required' => false,
                'mapped' => false,
                'attr' => ['placeholder' => 'Tunisie', 'class' => 'payment-field payment-field-carte', 'value' => 'Tunisie'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Paiement::class,
        ]);
    }
}

