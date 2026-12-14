<?php

use Drupal\convert_media_tags_to_markup\Plugin\Filter\ConvertLegacyMediaTagsToMarkup;
use PHPUnit\Framework\TestCase;

/**
 * Test ConvertLegacyMediaTagsToMarkup.
 *
 * @group convert_media_tags_to_markup
 */
#[Group('convert_media_tags_to_markup')]
class ConvertLegacyMediaTagsToMarkupTest extends TestCase {

  /**
   * Smoke test.
   */
  public function testSmoke() {
    $object = $this->getMockBuilder(ConvertLegacyMediaTagsToMarkup::class)
      ->disableOriginalConstructor()
      ->getMock();

    $this->assertTrue(is_object($object));
  }

}
