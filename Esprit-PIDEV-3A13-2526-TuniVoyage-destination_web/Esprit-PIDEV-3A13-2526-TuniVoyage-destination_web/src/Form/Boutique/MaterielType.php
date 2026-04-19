<?php

namespace App\Form\Boutique;

use App\Entity\Boutique\Categorie;
use App\Entity\Boutique\Materiel;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Vich\UploaderBundle\Form\Type\VichImageType;

class MaterielType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $materiel = $options['data'] instanceof Materiel ? $options['data'] : null;
        $requiresImageUpload = !$materiel instanceof Materiel || !$materiel->getImage();

        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['class' => 'form-control', 'rows' => 4],
            ])
            ->add('prix', NumberType::class, [
                'label' => 'Prix (DT)',
                'scale' => 2,
                'attr' => ['class' => 'form-control', 'step' => 0.01],
            ])
            ->add('quantite', IntegerType::class, [
                'label' => 'Quantite',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,
                'choice_label' => 'service',
                'label' => 'Categorie',
                'placeholder' => 'Choisir une categorie',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Televerser une image',
                'required' => $requiresImageUpload,
                'allow_delete' => true,
                'delete_label' => 'Supprimer l\'image actuelle',
                'download_uri' => false,
                'image_uri' => true,
                'asset_helper' => true,
                'attr' => ['class' => 'form-control'],
                'help' => 'L image sera enregistree automatiquement dans tunivoyage_uploads/boutique.',
                'constraints' => [
                    ...($requiresImageUpload ? [new NotNull(message: 'L image est obligatoire.')] : []),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Materiel::class,
            'attr' => ['novalidate' => 'novalidate'],
        ]);
    }
}
