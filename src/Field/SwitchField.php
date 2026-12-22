<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Field;

use GouveaTech\FormBuilder\Text\Text;

/**
 * On/off switch: a checkbox exposed with role="switch", whose state is also written as text next to it, so the
 * state never depends on colour alone.
 */
final class SwitchField extends AbstractToggleField
{
    private Text $onText;
    private Text $offText;

    public function __construct(string $name)
    {
        parent::__construct($name);
        $this->onText = Text::key('fb.ui.switch_on', [], 'On');
        $this->offText = Text::key('fb.ui.switch_off', [], 'Off');
    }

    public function type(): string
    {
        return 'switch';
    }

    public function stateTexts(string|Text $on, string|Text $off): static
    {
        $copy = clone $this;
        $copy->onText = Text::from($on);
        $copy->offText = Text::from($off);

        return $copy;
    }

    public function onText(): Text
    {
        return $this->onText;
    }

    public function offText(): Text
    {
        return $this->offText;
    }
}