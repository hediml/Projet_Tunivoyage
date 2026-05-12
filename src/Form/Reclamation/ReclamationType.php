<?php

namespace App\Form\Reclamation;

use App\Entity\Reclamation\Reclamation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichImageType;

class ReclamationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('type', ChoiceType::class, [
                'label' => 'Type',
                'choices' => array_combine(Reclamation::TYPES, Reclamation::TYPES),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('nomClient', TextType::class, [
                'label' => 'Nom client',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('emailClient', TextType::class, [
                'label' => 'Email client',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message',
                'attr' => ['class' => 'form-control', 'rows' => 6],
            ]);

        if ($options['admin_mode']) {
            $builder
                ->add('reponseAdmin', TextareaType::class, [
                    'label' => 'Reponse admin',
                    'required' => false,
                    'attr' => ['class' => 'form-control', 'rows' => 5],
                ]);
        } else {
            $builder->add('imageFile', VichImageType::class, [
                'label' => 'Piece jointe (optionnel, preuve visuelle)',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => true,
                'attr' => ['class' => 'form-control'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reclamation::class,
            'admin_mode' => false,
            'attr' => ['novalidate' => 'novalidate'],
        ]);

        $resolver->setAllowedTypes('admin_mode', 'bool');
    }
}
