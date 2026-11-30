<?php

declare(strict_types=1);

namespace WishgranterProject\MusicRadar\Searching\Sorting\Criteria;

use WishgranterProject\MusicProbe\DescriptionInterface;
use WishgranterProject\MusicProbe\ResourceInterface;
use WishgranterProject\MusicProbe\Helper\Text;

/**
 * Scores points on the presence of specific terms.
 * The more it appears, greater the score.
 */
class UndesirableCriterion extends BaseCriterion implements CriterionInterface
{
    /**
     * @var array
     *   Keeps track of descriptions we already checked, so we may avoid
     *   repeating ourselves.
     */
    protected array $descriptionChecked = [];

    /**
     * Constructor.
     *
     * @param int $weight
     *   How much this criteria weights when tallying the resource's likeness
     *   to the description.
     * @param string $term
     *   A term we rather not have in our search results.
     */
    public function __construct(
        protected int $weight = -1,
        protected string $term = '',
    ) {
        parent::__construct($weight);
    }

    /**
     * {@inheritdoc}
     */
    public function getId(): string
    {
        return 'criterion:undesirable:' . $this->term;
    }

    /**
     * {@inheritdoc}
     */
    protected function getPoints(ResourceInterface $forResource, DescriptionInterface $basedOnDescription): int
    {
        $score = 0;

        // That would be counterproductive.
        if ($this->term == 'cover' && $basedOnDescription->getCover()) {
            return 0;
        }

        // If the term actually makes part of of the description, counting it
        // would be counterproductive.
        if ($this->isTermInDescription($this->term, $basedOnDescription)) {
            return 0;
        }

        $fields = array_filter([
            $forResource->getTitle(),
            $forResource->getDescription(),
        ]);

        foreach ($fields as $field) {
            if (!$this->containsText($field, $this->term)) {
                continue;
            }

            return 1;
        }

        return 0;
    }

    /**
     * Checks the presence of $term in $description.
     *
     * @param string $term
     *   The undesirable term.
     * @param WishgranterProject\MusicProbe\DescriptionInterface $description
     *   The description.
     *
     * @return bool
     *   Whether or not $term is present in $description.
     */
    protected function isTermInDescription(string $term, DescriptionInterface $description): bool
    {
        $key = (string) $description;

        if (array_key_exists($key, $this->descriptionChecked)) {
            return $this->descriptionChecked[$key];
        }

        $fields = array_filter(array_values(
            $description->toArray()
        ));

        foreach ($fields as $field) {
            if (!$this->containsText($field, $term)) {
                continue;
            }

            return $this->descriptionChecked[$key] = true;
        }

        return $this->descriptionChecked[$key] = false;
    }
}
