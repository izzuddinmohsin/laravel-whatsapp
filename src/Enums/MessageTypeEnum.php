<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Enums;

enum MessageTypeEnum: string {
    case TEXT = 'text';
    case IMAGE = 'image';
    case AUDIO = 'audio';
    case VIDEO = 'video';
    case DOCUMENT = 'document';
    case LOCATION = 'location';
    case CONTACT = 'contact';
    case STICKER = 'sticker';
    case BUTTONS = 'buttons';
    case LIST = 'list';

    public function label(): string {
        return match ($this) {
            self::TEXT => 'Text',
            self::IMAGE => 'Image',
            self::AUDIO => 'Audio',
            self::VIDEO => 'Video',
            self::DOCUMENT => 'Document',
            self::LOCATION => 'Location',
            self::CONTACT => 'Contact',
            self::STICKER => 'Sticker',
            self::BUTTONS => 'Buttons',
            self::LIST => 'List',
        };
    }
}
