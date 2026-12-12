<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Bundle\Admin\Forms\Letters;

use ByTIC\DocumentGenerator\Bundle\Library\Form\FormModel;
use ByTIC\DocumentGenerator\Letters\Dto\Format;
use ByTIC\DocumentGenerator\Letters\Dto\Orientation;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->addSelect('orientation', translator()->trans('orientation'), true);
        foreach (Orientation::cases() as $orientation) {
            $this->orientation->addOption($orientation->value, $orientation->name);
        }

        $this->addSelect('format', translator()->trans('format'), true);
        foreach (Format::cases() as $format) {
            $this->format->addOption($format->value, $format->name);
        }

        $this->addButton('save', translator()->trans('submit'));
    }

    public function getDataFromModel()
    {
        parent::getDataFromModel();
        $this->setAction($this->getModel()->getURL());
    }
}