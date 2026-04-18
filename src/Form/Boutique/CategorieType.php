<?php

namespace App\Form\Boutique;

use App\Entity\Boutique\Categorie;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CategorieType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('service', TextType::class, [
            'label' => 'Service',
            'attr' => [
                'class' => 'form-control',
                'placeholder' => 'Ex: Camping, Randonnee, Accessoires',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Categorie::class,
<<<<<<< HEAD
=======
            'attr' => ['novalidate' => 'novalidate'],
>>>>>>> origin/HEDI_WEB1
        ]);
    }
}
