<?php

namespace App\Form\Forum;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Form Type pour soumettre une note (rating) sur un post.
 * Utilisable en HTML ou directement dans les contrôleurs API.
 */
final class PostRatingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('value', ChoiceType::class, [
                'label' => 'Votre note',
                'choices' => [
                    '⭐ (Très mauvais)' => 1,
                    '⭐⭐ (Mauvais)' => 2,
                    '⭐⭐⭐ (Moyen)' => 3,
                    '⭐⭐⭐⭐ (Bon)' => 4,
                    '⭐⭐⭐⭐⭐ (Excellent)' => 5,
                ],
                'expanded' => true,
                'multiple' => false,
                'required' => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'post_rating',
        ]);
    }
}
