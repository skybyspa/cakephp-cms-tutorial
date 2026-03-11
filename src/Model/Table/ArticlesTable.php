<?php
// src/Model/Table/ArticlesTable.php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Utility\Text;
use Cake\Event\EventInterface;
use Cake\Validation\Validator;
use Cake\ORM\Query\SelectQuery;

class ArticlesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->addBehavior('Timestamp');
        // Whatever string you pass into belongsToMany(),
        // hasMany(), belongsTo(), etc. is the name you
        // then use in contain(). So they must match exactly.
        $this->belongsToMany('Tags', [
            'joinTable' => 'articles_tags',
            'dependent' => true,
        ]);
    }

    public function beforeSave(EventInterface $event, $entity, $options): void
    {
        if ($entity->tag_string)
        {
            $entity->tags = $this->_buildTags($entity->tag_string);
        }

        if ($entity->isNew() && !$entity->slug)
        {
            $sluggedTitle = Text::slug($entity->title);
            $entity->slug = substr($sluggedTitle, 0, 191);
        }
    }

    protected function _buildTags(string $tagString): array
    {
        // explode splits "php, cakephp, php" into ["php", " cakephp", " php"]
        // array_map('trim', ...) strips whitespace from each → ["php", "cakephp", "php"]
        // array_filter removes any empty values from double-commas or trailing commas
        // array_unique deduplicates → ["php", "cakephp"]
        $newTags = array_map('trim', explode(',', $tagString));
        $newTags = array_filter($newTags);
        $newTags = array_unique($newTags);

        // Fetches any tags from the
        // database that match the submitted titles,
        // so they can be reused rather than duplicated.
        $out= [];
        $tags = $this->Tags->find()
            ->where(['Tags.title IN' => $newTags])
            ->all();

        // Loops through the titles of the database
        // matches and removes them from $newTags.
        // After this, $newTags contains only tags that
        // don't exist in the DB yet.
        foreach ($tags->extract('title') as $existing)
        {
            $index = array_search($existing, $newTags);
            if ($index !== false) {
                unset($newTags[$index]);
            }
        }

        // Adds the already-persisted Tag entities
        // to the output array.
        foreach ($tags as $tag)
        {
            $out[] = $tag;
        }

        // For each tag that didn't exist in the
        // DB, creates a new (unsaved) Tag entity.
        // CakePHP will insert these when the article is saved.
        foreach($newTags as $tag)
        {
            $out[] = $this->Tags->newEntity(['title' => $tag]);
        }

        return $out;
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->notEmptySTring('title')
            ->minLength('title', 5)
            ->maxLength('title', 255)

            ->notEmptySTring('body')
            ->minLength('body', 10);

        return $validator;
    }

    public function findTagged(SelectQuery $query, array $tags = []): SelectQuery
    {
        // Explicitly lists which Article columns to fetch —
        // avoids pulling unnecessary data and is required for
        // DISTINCT to work correctly.
        $columns = [
            'Articles.id', 'Articles.user_id', 'Articles.title',
            'Articles.body', 'Articles.published', 'Articles.created',
            'Articles.slug',
        ];

        // Deduplication is necessary because
        // joining with Tags can produce multiple
        // rows per article (one per tag).
        $query = $query
            ->select($columns)
            ->distinct($columns);

        // Case 1: no tags provided
        if (!$tags)
        {
            $query->leftJoinWith('Tags')
                ->where(['Tags.title IS' => null]);
        }

        // Case 2: tags provided
        else
        {
            $query->innerJoinWith('Tags')
                ->where(['Tags.title IN' => $tags]);
        }

        return $query->groupBy(['Articles.id']);
    }
}
