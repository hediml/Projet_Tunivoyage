<?php

namespace App\Form;

use App\Entity\Destination;
use App\Entity\TypeDestination;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Vich\UploaderBundle\Form\Type\VichImageType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class DestinationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('typeDestination', EntityType::class, [
                'class' => TypeDestination::class,
                'choice_label' => 'nom',
                'label' => 'Type de destination',
                'placeholder' => 'Choisir un type',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['class' => 'form-control', 'rows' => 4],
            ])
            ->add('region', ChoiceType::class, [
                'label' => 'Region',
                'placeholder' => 'Choisir une region',
                'choices' => array_combine(Destination::REGIONS, Destination::REGIONS),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('adresse', TextType::class, [
                'label' => 'Adresse',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('dateVoyage', DateTimeType::class, [
                'label' => 'Date du voyage',
                'widget' => 'single_text',
                'input' => 'datetime',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('duree', TextType::class, [
                'label' => 'Duree',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: 2 jours / 1 nuit'],
            ])
            ->add('difficulte', ChoiceType::class, [
                'label' => 'Difficulte',
                'placeholder' => 'Choisir une difficulte',
                'choices' => array_combine(Destination::DIFFICULTES, Destination::DIFFICULTES),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'placeholder' => 'Choisir un statut',
                'choices' => array_combine(Destination::STATUTS, Destination::STATUTS),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('note', NumberType::class, [
                'label' => 'Note',
                'required' => false,
                'scale' => 1,
                'html5' => true,
                'attr' => ['class' => 'form-control', 'step' => 0.1],
            ])
            ->add('image', TextType::class, [
                'label' => 'URL ou chemin de l image',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => '/uploads/... ou https://...'],
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Televerser une image',
                'required' => false,
                'allow_delete' => true,
                'delete_label' => 'Supprimer l\'image existante',
                'download_uri' => false,
                'image_uri' => true,
                'asset_helper' => true,
                'attr' => ['class' => 'form-control'],
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        extensions: ['png', 'jpg', 'jpeg', 'webp'],
                        extensionsMessage: 'Formats acceptes: png, jpg, jpeg, webp.'
                    ),
                ],
            ])
            ->add('typeDestinationHidden', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Destination::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
