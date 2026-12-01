<?php

declare(strict_types=1);

namespace ByTIC\DocumentGenerator\Bundle\Admin\Forms\Letters;

use ByTIC\DocumentGenerator\Bundle\Library\Form\FormModel;

class DetailsForm extends FormModel
{
    public function initialize()
    {
        parent::initialize();

        $this->addSelect('orientation', translator()->trans('orientation'), true);
        $this->orientation->addOption('l', 'Landscape');
        $this->orientation->addOption('p', 'Portrait');

        $this->addSelect('format', translator()->trans('format'), true);
        $this->format->addOption('A4', 'A4');
        $this->format->addOption('A3', 'A3');

        $this->addButton('save', translator()->trans('submit'));
    }

    public function getDataFromModel()
    {
        parent::getDataFromModel();
        $this->setAction($this->getModel()->getURL());
    }
}