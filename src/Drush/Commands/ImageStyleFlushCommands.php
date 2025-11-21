<?php

namespace Drupal\s3fs_image_flush\Drush\Commands;

use Drupal\Core\Database\Connection;
use Drush\Commands\DrushCommands;
use Drush\Attributes as CLI;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for flushing image style derivatives from S3.
 */
final class ImageStyleFlushCommands extends DrushCommands {

  /**
   * Constructs an ImageStyleFlushCommands object.
   */
  public function __construct(
    private readonly Connection $database,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('database')
    );
  }

  /**
   * Flush image style derivatives from S3.
   */
  #[CLI\Command(name: 'image-style:s3-flush', aliases: ['isf3', 's3-flush'])]
  #[CLI\Argument(name: 'style_name', description: 'The image style machine name, "all", or NULL for interactive.')]
  #[CLI\Usage(name: 'drush isf3', description: 'Interactive style selection')]
  #[CLI\Usage(name: 'drush isf3 medium', description: 'Flush medium image style')]
  #[CLI\Usage(name: 'drush isf3 all', description: 'Flush all image styles')]
  public function flushS3(?string $style_name = NULL): void {
    if ($style_name === NULL) {
      $style_name = $this->selectStyleInteractive();
    }

    if ($style_name === 'all') {
      $this->flushAllStyles();
    }
    else {
      $this->flushSingleStyle($style_name);
    }
  }

  /**
   * Display interactive menu for style selection.
   */
  protected function selectStyleInteractive(): string {
    $style_storage = \Drupal::entityTypeManager()->getStorage('image_style');
    $styles = $style_storage->loadMultiple();

    $choices = ['all' => 'all'];
    foreach ($styles as $style_id => $style) {
      $choices[$style_id] = $style_id;
    }

    return $this->io()->choice('Choose a style to flush', $choices, 'all');
  }

  /**
   * Flush all image styles.
   */
  protected function flushAllStyles(): void {
    $style_storage = \Drupal::entityTypeManager()->getStorage('image_style');
    $styles = $style_storage->loadMultiple();

    $total_styles = count($styles);
    $flushed_count = 0;

    foreach ($styles as $style_id => $style) {
      $this->flushSingleStyle($style_id);
      $flushed_count++;
    }

    $this->io()->success("Flushed $flushed_count of $total_styles image styles");
  }

  /**
   * Flush a single image style.
   */
  protected function flushSingleStyle(string $style_name): void {
    $style_storage = \Drupal::entityTypeManager()->getStorage('image_style');
    $style = $style_storage->load($style_name);

    if ($style === NULL) {
      $this->io()->error("Image style '$style_name' does not exist");
      return;
    }

    $query = $this->database->select('s3fs_file', 'f')
      ->fields('f', ['uri'])
      ->condition('uri', 'public://styles/' . $style_name . '/%', 'LIKE')
      ->condition('dir', 0, '=');
    $file_uris = $query->execute()->fetchCol();

    $deleted_count = 0;
    foreach ($file_uris as $uri) {
      if (file_exists($uri)) {
        if (@unlink($uri)) {
          $deleted_count++;
        }
      }
    }

    $this->database->delete('s3fs_file')
      ->condition('uri', 'public://styles/' . $style_name . '/%', 'LIKE')
      ->condition('dir', 0, '=')
      ->execute();

    \Drupal::service('cache.render')->deleteAll();
    clearstatcache(TRUE);

    $this->io()->success("Image style $style_name flushed");
  }

}
