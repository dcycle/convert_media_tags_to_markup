<?php

namespace Drupal\convert_media_tags_to_markup\ConvertMediaTagsToMarkup;

use Drupal\Component\Utility\Html;
use Drupal\convert_media_tags_to_markup\traits\CommonUtilities;
use Drupal\convert_media_tags_to_markup\traits\Singleton;

/**
 * Converts Drupal media WYSIWYG tokens embedded in text into HTML image markup.
 */
class App {

  const MEDIA_WYSIWYG_TOKEN_REGEX = '/\[\[\{.*?"type":"media".+?\}\]\]/s';

  use Singleton;
  use CommonUtilities;

  /**
   * Filter text.
   *
   * The is the heart of this module: change media tags code to an actual
   * image tag. This can be done by the filter plugin or by the DbReplacer
   * object.
   *
   * @param string $text
   *   The text to filter.
   *
   * @return string
   *   The filtered text.
   */
  public function filterText(string $text) : string {
    $rendered_text = $text;
    $count = 1;
    preg_match_all(self::MEDIA_WYSIWYG_TOKEN_REGEX, $text, $matches);
    if (!empty($matches[0])) {
      foreach ($matches[0] as $match) {
        $replacement = $this->tokenToMarkup([$match], FALSE);
        $rendered_text = str_replace($match, $replacement, $rendered_text, $count);
      }
    }
    return $rendered_text;
  }

  /**
   * Replace callback to convert a media file tag into HTML markup.
   *
   * This code is adapted from
   * http://cgit.drupalcode.org/media/tree/modules/media_wysiwyg/includes/media_wysiwyg.filter.inc?h=7.x-3.x.
   *
   * @param array $match
   *   Takes a match of tag code.
   * @param bool $wysiwyg
   *   Set to TRUE if called from within the WYSIWYG text area editor.
   *
   * @return string
   *   The HTML markup representation of the tag, or an empty string on failure.
   */
  public function tokenToMarkup(array $match, $wysiwyg = FALSE) {
    try {
      $match = str_replace("[[", "", $match);
      $match = str_replace("]]", "", $match);
      if (!isset($match[0])) {
        throw new \Exception('Unable to find matching tag');
      }

      $tag = $match[0];

      $tag_info = $this->drupalJsonDecode($tag);
      if (!isset($tag_info['fid'])) {
        throw new \Exception('No file Id');
      }

      $fid = (int) $tag_info['fid'];
      $file = $this->fileLoad($fid);
      $uri = $file->getFileUri();
      // @phpstan-ignore-next-line
      $filepath = \Drupal::service('file_url_generator')->transformRelative(\Drupal::service('file_url_generator')->generateAbsoluteString($uri));
      // Every value below comes from user-supplied legacy content, so it must
      // be escaped (or cast to int) before going into HTML attributes.
      $attributes = isset($tag_info['attributes']) && is_array($tag_info['attributes']) ? $tag_info['attributes'] : [];
      $alt = $this->attributeValue($attributes, 'alt');
      $title = $alt;
      $height = empty($attributes['height']) ? '' : 'height="' . (int) $attributes['height'] . '"';
      $width = empty($attributes['width']) ? '' : 'width="' . (int) $attributes['width'] . '"';
      $class = $this->attributeValue($attributes, 'class');
      $style = $this->attributeValue($attributes, 'style');
      $filepath = Html::escape($filepath);
      $output = '
      <div class="media media-element-container media-default">
        <div id="file-' . $fid . '" class="file file-image">
          <div class="content">
            <img style="' . $style . '" alt="' . $alt . '" title="' . $title . '" class="' . $class . '" src="' . $filepath . '" ' . $height . ' ' . $width . '>
          </div>
        </div>
      </div>';
      return $output;
    }
    catch (\Throwable $t) {
      $this->watchdogThrowable($t);
      return '';
    }
  }

  /**
   * Get an HTML-escaped string attribute from a media tag's attributes.
   *
   * @param array $attributes
   *   The attributes array of a decoded media tag.
   * @param string $name
   *   The attribute name, for example "alt".
   *
   * @return string
   *   The escaped value, or an empty string if it is missing or not a scalar.
   */
  protected function attributeValue(array $attributes, string $name) : string {
    if (empty($attributes[$name]) || !is_scalar($attributes[$name])) {
      return '';
    }
    return Html::escape((string) $attributes[$name]);
  }

}
