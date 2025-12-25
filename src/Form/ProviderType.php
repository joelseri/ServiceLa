<?php

// src/Form/ProviderType.php
namespace App\Form;

use App\Entity\Provider;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichFileType;

class ProviderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du prestataire',
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Métier',
                'choices' => [
                    'Coiffure & Beauté' => [
                        'Coiffeur' => 'Coiffeur',
                        'Barbier' => 'Barbier',
                        'Esthéticienne' => 'Esthéticienne',
                        'Maquilleur' => 'Maquilleur',
                    ],
                    'Réparation & Entretien' => [
                        'Plombier' => 'Plombier',
                        'Electricien' => 'Electricien',
                        'Mécanicien' => 'Mécanicien',
                        'Climatisation' => 'Climatisation',
                    ],
                    'Construction & Rénovation' => [
                        'Maçon' => 'Maçon',
                        'Menuisier' => 'Menuisier',
                        'Peintre' => 'Peintre',
                    ],
                    'Services domestiques' => [
                        'Ménage' => 'Ménage',
                        'Jardinage' => 'Jardinage',
                        'Lessive' => 'Lessive',
                    ],
                    'Technologie' => [
                        'Informaticien' => 'Informaticien',
                        'Réparateur téléphone' => 'Réparateur téléphone',
                    ],
                ],
                'placeholder' => 'Choisir un métier',
            ])
            ->add('zone', ChoiceType::class, [
                'label' => 'Zone d\'intervention',
                'choices' => [
                    'Abidjan Nord' => [
                        'Cocody' => 'Cocody',
                        'Plateau' => 'Plateau',
                        'Adjamé' => 'Adjamé',
                        'Abobo' => 'Abobo',
                        'Attécoubé' => 'Attécoubé',
                    ],
                    'Abidjan Sud' => [
                        'Marcory' => 'Marcory',
                        'Koumassi' => 'Koumassi',
                        'Port-Bouët' => 'Port-Bouët',
                        'Vridi' => 'Vridi',
                    ],
                    'Abidjan Ouest' => [
                        'Yopougon' => 'Yopougon',
                        'Songon' => 'Songon',
                    ],
                    'Communes environnantes' => [
                        'Bingerville' => 'Bingerville',
                        'Anyama' => 'Anyama',
                        'Grand-Bassam' => 'Grand-Bassam',
                    ],
                    'Toute la ville' => 'Toute la ville',
                ],
                'placeholder' => 'Choisir une zone',
            ])
            ->add('phone', TextType::class, [
        'label' => 'Téléphone',
        'required' => true,
    ])
            ->add('price', MoneyType::class, [
                'label' => 'Tarif proposé',
                'currency' => 'CFA',
                'required' => false,
                'scale' => 2,
                'attr' => [
                    'placeholder' => 'Ex: 50.00',
                ],
            ])
            ->add('description', \Symfony\Component\Form\Extension\Core\Type\TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'rows' => 4,
                    'placeholder' => 'Décrivez vos services, votre expérience...',
                ],
            ])
            ->add('imageFile', VichFileType::class, [
                'label' => 'Image du prestataire',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Provider::class,
        ]);
    }
}
