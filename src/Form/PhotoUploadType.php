<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotBlank;

class PhotoUploadType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('file', FileType::class, [
            'label' => 'Photo du chantier',
            'mapped' => false,
            'constraints' => [
                new NotBlank(message: 'Sélectionnez une photo.'),
                new Image(
                    maxSize: '8M',
                    maxWidth: 6000,
                    maxHeight: 6000,
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                    mimeTypesMessage: 'La photo doit être au format JPG, PNG ou WebP.',
                ),
            ],
        ]);
    }
}
