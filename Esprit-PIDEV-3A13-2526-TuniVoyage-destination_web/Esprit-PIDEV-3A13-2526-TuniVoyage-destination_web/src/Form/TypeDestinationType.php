<?php

namespace App\Form;

use App\Entity\TypeDestination;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TypeDestinationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('nom', TextType::class, [
            'label' => 'Nom du type',
            'attr' => [
                'class' => 'form-control',
                'placeholder' => 'Ex: Randonnee, Camping, Trek',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TypeDestination::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
