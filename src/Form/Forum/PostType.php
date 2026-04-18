<?php

namespace App\Form\Forum;

use App\Entity\Forum\Post;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class PostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => false,
<<<<<<< HEAD
                'empty_data' => '',
=======
>>>>>>> origin/HEDI_WEB1
                'attr' => [
                    'rows' => $options['rows'],
                    'placeholder' => $options['placeholder'],
                ],
            ])
            ->add('imageFile', FileType::class, [
                'label' => false,
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        maxSizeMessage: 'L image ne doit pas depasser 5 Mo.',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                        mimeTypesMessage: 'Seules les images JPG, PNG, GIF ou WEBP sont autorisees.'
                    ),
                ],
                'attr' => [
                    'accept' => 'image/*',
                ],
            ]);

        if ($options['include_sentiment']) {
            $builder->add('sentiment', ChoiceType::class, [
                'label' => false,
                'choices' => [
                    'Neutre 😐' => Post::SENTIMENT_NEUTRAL,
                    'Heureux 😊' => Post::SENTIMENT_POSITIVE,
                    'Triste 😢' => Post::SENTIMENT_NEGATIVE,
                ],
                'expanded' => $options['sentiment_as_bar'],
                'multiple' => false,
            ]);
        }

        if ($options['allow_remove_image']) {
            $builder->add('removeImage', CheckboxType::class, [
                'label' => false,
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Post::class,
            'include_sentiment' => false,
            'sentiment_as_bar' => false,
            'allow_remove_image' => false,
            'placeholder' => 'Quoi de neuf ? Partagez votre experience...',
            'rows' => 5,
        ]);

        $resolver->setAllowedTypes('include_sentiment', 'bool');
        $resolver->setAllowedTypes('sentiment_as_bar', 'bool');
        $resolver->setAllowedTypes('allow_remove_image', 'bool');
        $resolver->setAllowedTypes('placeholder', 'string');
        $resolver->setAllowedTypes('rows', 'int');
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
