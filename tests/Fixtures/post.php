<?php

/**
 * Model for the `posts` table created by tests/Integration/DatabaseTestCase.php.
 *
 * @property string|int|null $id
 * @property string|null $title
 * @property string|null $body
 * @property string|int|null $views
 * @property string|int|null $is_admin
 * @property string|null $published_at
 * @method array<string, mixed> findByTitle(mixed $value)
 */
class post extends \Flavor\Database\Model
{
}
