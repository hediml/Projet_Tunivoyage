<?php

namespace App\Form\Boutique;

use App\Entity\Boutique\Commande;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CommandeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prenom',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('cin', IntegerType::class, [
                'label' => 'CIN',
<<<<<<< HEAD
                'attr' => ['class' => 'form-control', 'min' => 10000000, 'max' => 99999999],
=======
                'attr' => ['class' => 'form-control'],
>>>>>>> origin/HEDI_WEB1
            ])
            ->add('localisation', TextType::class, [
                'label' => 'Localisation',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('telephone', TextType::class, [
                'label' => 'Telephone',
                'required' => false,
                'attr' => ['class' => 'form-control', 'placeholder' => 'Ex: 20123456 ou +216 20123456'],
            ])
            ->add('email', TextType::class, [
                'label' => 'Email',
                'required' => false,
                'attr' => ['class' => 'form-control'],
            ])
            ->add('modePaiement', ChoiceType::class, [
                'label' => 'Mode de paiement',
                'choices' => array_combine(Commande::MODES_PAIEMENT, Commande::MODES_PAIEMENT),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('fraisLivraison', NumberType::class, [
                'label' => 'Frais de livraison',
                'scale' => 2,
<<<<<<< HEAD
                'attr' => ['class' => 'form-control', 'min' => 0, 'step' => 0.01],
=======
                'attr' => ['class' => 'form-control', 'step' => 0.01],
>>>>>>> origin/HEDI_WEB1
            ]);

        if ($options['include_quantity']) {
            $builder->add('quantity', IntegerType::class, [
                'label' => 'Quantite',
                'mapped' => false,
                'data' => $options['quantity'],
                'attr' => [
                    'class' => 'form-control',
<<<<<<< HEAD
                    'min' => 1,
                    'max' => $options['quantity_max'],
=======
>>>>>>> origin/HEDI_WEB1
                ],
            ]);
        }

        if ($options['show_status']) {
            $builder->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => array_combine(Commande::STATUTS, Commande::STATUTS),
                'attr' => ['class' => 'form-control'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Commande::class,
            'show_status' => false,
            'include_quantity' => false,
            'quantity' => 1,
            'quantity_max' => 1,
<<<<<<< HEAD
=======
            'attr' => ['novalidate' => 'novalidate'],
>>>>>>> origin/HEDI_WEB1
        ]);

        $resolver->setAllowedTypes('show_status', 'bool');
        $resolver->setAllowedTypes('include_quantity', 'bool');
        $resolver->setAllowedTypes('quantity', 'int');
        $resolver->setAllowedTypes('quantity_max', 'int');
    }
}
