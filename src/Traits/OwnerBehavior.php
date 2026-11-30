<?php

namespace Itstructure\MFU\Traits;

use Illuminate\Database\Eloquent\Model;

trait OwnerBehavior
{
    /**
     * @var array
     */
    protected $behaviorValues = [];

    /**
     * @var bool
     */
    protected $removeDependencies = false;

    /**
     * @param string $attribute
     * @param mixed $value
     * @return $this
     */
    public function setBehaviorValue(string $attribute, $value)
    {
        $this->behaviorValues[$attribute] = $value;
        return $this;
    }

    /**
     * @param string $attribute
     * @return mixed
     */
    public function getBehaviorValue(string $attribute)
    {
        return $this->behaviorValues[$attribute] ?? null;
    }

    /**
     * Was the attribute passed (by fill() or setBehaviorValue()), even with an empty value.
     * @param string $attribute
     * @return bool
     */
    public function hasBehaviorValue(string $attribute): bool
    {
        return array_key_exists($attribute, $this->behaviorValues);
    }

    /**
     * @param bool $removeDependencies
     * @return $this
     */
    public function setRemoveDependencies(bool $removeDependencies)
    {
        $this->removeDependencies = $removeDependencies;
        return $this;
    }

    /**
     * @return bool
     */
    public function getRemoveDependencies(): bool
    {
        return $this->removeDependencies;
    }

    /**
     * @param array $attributes
     * @return Model
     */
    public function fill(array $attributes)
    {
        foreach (static::getBehaviorAttributes() as $behaviorAttribute) {
            // array_key_exists(), not isset(): an empty field of a form comes as null, and it must clear the link
            if (array_key_exists($behaviorAttribute, $attributes)) {
                $this->setBehaviorValue($behaviorAttribute, $attributes[$behaviorAttribute]);
            }
        }
        return parent::fill($attributes);
    }
}