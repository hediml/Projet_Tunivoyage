<?php

namespace App\Form\Messages;

use Symfony\Component\Form\AbstractType;
<<<<<<< HEAD
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\HttpFoundation\File\UploadedFile;
=======
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
>>>>>>> origin/HEDI_WEB1
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;

class MessageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('content', TextareaType::class, [
                'label' => false,
                'required' => false,
<<<<<<< HEAD
                'empty_data' => '',
=======
>>>>>>> origin/HEDI_WEB1
                'attr' => [
                    'rows' => 1,
                ],
                'constraints' => [
                    new Length(max: 1000, maxMessage: 'Le message ne doit pas depasser 1000 caracteres.'),
                ],
            ])
            ->add('attachment', FileType::class, [
                'label' => false,
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '12M',
                        maxSizeMessage: 'La piece jointe ne doit pas depasser 12 Mo.',
                        mimeTypes: [
                            'image/jpeg',
                            'image/pjpeg',
                            'image/jpg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                            'image/heic',
                            'image/heif',
                            'image/svg+xml',
                            'application/pdf',
                            'text/plain',
                            'text/csv',
                            'application/rtf',
                            'text/rtf',
                            'application/msword',
                            'application/vnd.ms-word.document.macroenabled.12',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-excel',
                            'application/vnd.ms-excel.sheet.macroenabled.12',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-powerpoint',
                            'application/vnd.ms-powerpoint.presentation.macroenabled.12',
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'application/vnd.oasis.opendocument.text',
                            'application/vnd.oasis.opendocument.spreadsheet',
                            'application/vnd.oasis.opendocument.presentation',
<<<<<<< HEAD
                            'audio/webm',
                            'audio/mpeg',
                            'audio/mp3',
                            'audio/mp4',
                            'audio/x-m4a',
                            'audio/aac',
                            'audio/wav',
                            'audio/x-wav',
                            'audio/ogg',
                            'audio/oga',
                            'video/webm',
=======
                            'audio/mpeg',
                            'audio/mp3',
                            'audio/wav',
                            'audio/x-wav',
                            'audio/ogg',
>>>>>>> origin/HEDI_WEB1
                            'video/mp4',
                            'video/quicktime',
                            'application/zip',
                            'application/x-zip',
                            'application/x-zip-compressed',
                            'application/x-rar-compressed',
                            'application/vnd.rar',
                            'application/x-7z-compressed',
                        ],
<<<<<<< HEAD
                        mimeTypesMessage: 'Types autorises: images, audio, PDF, TXT, CSV, RTF, DOC/DOCX, XLS/XLSX, PPT/PPTX, ODT/ODS/ODP, video, ZIP, RAR et 7Z.'
=======
                        mimeTypesMessage: 'Types autorises: images, PDF, TXT, CSV, RTF, DOC/DOCX, XLS/XLSX, PPT/PPTX, ODT/ODS/ODP, audio/video, ZIP, RAR et 7Z.'
>>>>>>> origin/HEDI_WEB1
                    ),
                ],
                'attr' => [
                    'accept' => 'image/*,audio/*,video/*,.pdf,.txt,.csv,.rtf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.zip,.rar,.7z',
                ],
            ])
            ->add('sharedPostId', HiddenType::class, [
                'mapped' => false,
                'required' => false,
            ]);
<<<<<<< HEAD

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getForm();
            $data = (array) $event->getData();

            $content = trim(strip_tags((string) ($data['content'] ?? '')));
            $hasAttachment = $form->has('attachment') && $form->get('attachment')->getData() instanceof UploadedFile;
            $hasSharedPost = trim((string) ($form->has('sharedPostId') ? $form->get('sharedPostId')->getData() : '')) !== '';

            if ($content === '' && !$hasAttachment && !$hasSharedPost) {
                $form->get('content')->addError(new FormError('Il faut taper au minimum un seul caractere ou joindre un fichier.'));
            }
        });
=======
>>>>>>> origin/HEDI_WEB1
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'send_message',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
