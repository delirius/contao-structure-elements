<?php

declare(strict_types=1);

/*
 * This file is part of Structure elements.
 *
 * (c) Daniel Herren 2023 <contao@delirius.ch>
 * @license GPL-3.0-or-later
 * @link https://github.com/delirius/contao-structure-elements
 */

namespace Delirius\ContaoStructureElements\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Delirius\ContaoStructureElements\Rendering\StructureMarkup;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Template: content_element/structure_start.html.twig
 */
#[AsContentElement(type: self::TYPE, category: 'structure_elements')]
class StructureStartController extends AbstractContentElementController
{
    public const TYPE = 'structure_start';

    public function __construct(private readonly StructureMarkup $markup)
    {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        if ($this->isBackendScope($request)) {
            $template->set('structure', $this->markup->preview('tl_content', $model->row(), false));

            return $template->getResponse();
        }

        $template->set('tag_name', StructureMarkup::tag($model->strc_element));
        $template->set('custom_attributes', StructureMarkup::attributes($model->strc_element_attribute));

        return $template->getResponse();
    }
}
