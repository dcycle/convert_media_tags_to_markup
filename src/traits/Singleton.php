<?php

namespace Drupal\convert_media_tags_to_markup\traits;

/**
 * Implements the Singleton design pattern.
 */
trait Singleton {

  /**
   * Internal instance variable.
   *
   * @var object|null
   */
  private static $instance;

  /**
   * Implements the Singleton design pattern.
   *
   * @return mixed
   *   The single instance.
   */
  public static function instance() {
    $class = get_called_class();

    // @codingStandardsIgnoreStart
    if (!$class::$instance) {
      $class::$instance = $class::create();
    }
    // @codingStandardsIgnoreEnd

    return $class::$instance;
  }

}
