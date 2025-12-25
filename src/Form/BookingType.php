<?php

namespace App\Form;

use App\Entity\Booking;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Date',
            ])
            ->add('time', TimeType::class, [
                'widget' => 'single_text',
                'label' => 'Heure',
            ])
            ->add('price', IntegerType::class, [
                'required' => false,
                'label' => 'Prix proposé (optionnel)',
            ]);

        // N'ajouter le champ téléphone que si l'utilisateur n'est pas connecté
        if (!$options['is_authenticated']) {
            $builder->add('clientPhone', TelType::class, [
                'mapped' => false,
                'label' => 'Votre numéro WhatsApp',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Booking::class,
            'is_authenticated' => false,
        ]);
    }
}
