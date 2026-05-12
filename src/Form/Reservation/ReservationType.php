<?php

namespace App\Form\Reservation;

use App\Entity\Destination\Destination;
use App\Entity\Reservation\Reservation;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('destination', EntityType::class, [
                'class' => Destination::class,
                'choice_label' => 'nom',
                'label' => 'Destination',
                'placeholder' => 'Choisir une destination',
                'choices' => $options['destination_choices'],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('dateReservation', DateType::class, [
                'label' => 'Date de reservation',
                'widget' => 'single_text',
                'input' => 'datetime',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('participants', IntegerType::class, [
                'label' => 'Participants',
                'attr' => [
                    'class' => 'form-control',
                    'min' => 1,
                    'max' => 10,
                ],
            ])
            ->add('terrain', ChoiceType::class, [
                'label' => 'Terrain',
                'placeholder' => 'Choisir un terrain',
                'choices' => array_combine(Reservation::TERRAINS, Reservation::TERRAINS),
                'expanded' => true,
            ])
            ->add('difficulte', ChoiceType::class, [
                'label' => 'Difficulte',
                'placeholder' => 'Choisir une difficulte',
                'choices' => array_combine(Reservation::DIFFICULTES, Reservation::DIFFICULTES),
                'expanded' => true,
            ])
            ->add('nomClient', TextType::class, [
                'label' => 'Nom complet',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Telephone',
                'attr' => ['class' => 'form-control'],
            ]);

        if ($options['show_status']) {
            $builder->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'En attente' => 'en_attente',
                    'Validee' => 'validee',
                    'Refusee' => 'refusee',
                ],
                'attr' => ['class' => 'form-control'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'show_status' => true,
            'destination_choices' => [],
            'attr' => ['novalidate' => 'novalidate'],
        ]);

        $resolver->setAllowedTypes('destination_choices', ['array']);
    }
}
