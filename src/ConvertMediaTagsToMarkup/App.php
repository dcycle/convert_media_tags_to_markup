<?php

namespace Drupal\convert_media_tags_to_markup\ConvertMediaTagsToMarkup;

use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\convert_media_tags_to_markup\traits\CommonUtilities;
use Drupal\convert_media_tags_to_markup\traits\Singleton;

/**
 * Represents the Closest Zip Code API.
 */
class App {

  const MEDIA_WYSIWYG_TOKEN_REGEX = '/\[\[\{.*?"type":"media".+?\}\]\]/s';

  use Singleton;
  use CommonUtilities;

  /**
   * The file URL generator.
   *
   * @var \Drupal\Core\File\FileUrlGeneratorInterface
   */
  protected $fileUrlGenerator;

  /**
   * Constructs an App object.
   *
   * @param \Drupal\Core\File\FileUrlGeneratorInterface $file_url_generator
   *   The file URL generator.
   */
  protected function __construct(FileUrlGeneratorInterface $file_url_generator) {
    $this->fileUrlGenerator = $file_url_generator;
  }

  /**
   * Creates an App instance.
   *
   * @return static
   *   The App instance.
   */
  public static function create() {
    return new static(\Drupal::service('file_url_generator'));
  }

  /**
   * Filter text.
   *
   * @param string $text
   *   The text to filter.
   *
   * @return string
   *   The filtered text.
   */
  public function filterText(string $text): string {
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
   * @param array $match
   *   Takes a match of tag code.
   * @param bool $wysiwyg
   *   Set to TRUE if called from within the WYSIWYG text area editor.
   *
   * @return string
   *   The HTML markup representation of the tag, or an empty string on failure.
   */
  public function tokenToMarkup(array $match, $wysiwyg = FALSE): string {
    try {
      $match = str_replace(["[[", "]]"], "", $match);
      $tag = $match[0];

      $tag_info = $this->drupalJsonDecode($tag);

      if (!isset($tag_info['fid'])) {
        throw new \Exception('No file Id');
      }

      $file = $this->fileLoad($tag_info['fid']);
      $uri = $file->getFileUri();

      $filepath = $this->fileUrlGenerator->transformRelative(
        $this->fileUrlGenerator->generateAbsoluteString($uri)
      );

      $alt = empty($tag_info['attributes']['alt']) ? '' : $tag_info['attributes']['alt'];
      $title = $alt;
      $height = empty($tag_info['attributes']['height']) ? '' : 'height="' . $tag_info['attributes']['height'] . '"';
      $width = empty($tag_info['attributes']['width']) ? '' : 'width="' . $tag_info['attributes']['width'] . '"';
      $class = empty($tag_info['attributes']['class']) ? '' : $tag_info['attributes']['class'];
      $style = empty($tag_info['attributes']['style']) ? '' : $tag_info['attributes']['style'];

      return '
      <div class="media media-element-container media-default">
        <div id="file-' . $tag_info['fid'] . '" class="file file-image">
          <div class="content">
            <img style="' . $style . '" alt="' . $alt . '" title="' . $title . '" class="' . $class . '" src="' . $filepath . '" ' . $height . ' ' . $width . '>
          </div>
        </div>
      </div>';
    }
    catch (\Throwable $t) {
      $this->watchdogThrowable($t);
      return '';
    }
  }

}
