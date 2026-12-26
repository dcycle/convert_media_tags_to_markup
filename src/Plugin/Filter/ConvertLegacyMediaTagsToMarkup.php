<?php

namespace Drupal\convert_media_tags_to_markup\Plugin\Filter;

use Drupal\convert_media_tags_to_markup\ConvertMediaTagsToMarkup\App;
use Drupal\convert_media_tags_to_markup\traits\CommonUtilities;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;

/**
 * Provides a filter for converting legacy media tags to markup.
 *
 * See ./README.md for details.
 * This code is adapted from
 * http://cgit.drupalcode.org/media/tree/modules/media_wysiwyg/includes/media_wysiwyg.filter.inc?h=7.x-3.x.
 */
#[Filter(
  id: 'convert_legacy_media_tags_to_markup',
  title: new TranslatableMarkup('Convert Legacy Media Tags to Markup'),
  type: FilterInterface::TYPE_TRANSFORM_IRREVERSIBLE,
  description: new TranslatableMarkup('See https://github.com/dcycle/convert_media_tags_to_markup for details.'),
)]
class ConvertLegacyMediaTagsToMarkup extends FilterBase {

  use CommonUtilities;

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode) {
    try {
      $processed_text = App::instance()->filterText($text);

      return (new FilterProcessResult())->setProcessedText($processed_text);
    }
    catch (\Exception $t) {
      $this->watchdogThrowable($t);
      return (new FilterProcessResult())->setProcessedText($text);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function tips($long = FALSE) {
    return '<p>Coverts legacy imported media tags to images.</p>';
  }

}
