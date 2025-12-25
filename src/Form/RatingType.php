<?php

namespace App\Form;

use App\Entity\Rating;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RatingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('score', ChoiceType::class, [
                'label' => 'Note',
                'choices' => [
                    '⭐ Très mauvais' => 1,
                    '⭐⭐ Mauvais' => 2,
                    '⭐⭐⭐ Moyen' => 3,
                    '⭐⭐⭐⭐ Bon' => 4,
                    '⭐⭐⭐⭐⭐ Excellent' => 5,
                ],
                'expanded' => false,
                'attr' => [
                    'class' => 'form-select form-select-lg'
                ]
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Votre commentaire (optionnel)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 4,
                    'placeholder' => 'Partagez votre expérience avec ce prestataire...'
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Rating::class,
        ]);
    }
}
