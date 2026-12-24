<?php
namespace FpiSliderPro\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ModuleDispatcher;

/**
 * Use Joomla's native module dispatcher so module parameters, language loading,
 * layout selection and the legacy entry file are handled by the CMS itself.
 */
class Dispatcher extends ModuleDispatcher
{
}
