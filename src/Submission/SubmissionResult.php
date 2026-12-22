<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Submission;

use GouveaTech\FormBuilder\Exception\NotValidException;

/** Outcome of FormProcessor::process(). */
final class SubmissionResult
{
    private function __construct(
        private readonly SubmissionStatus $status,
        private readonly FormState $state,
        private readonly ?ValidatedData $data,
        private readonly ?Rejection $rejection,
        private readonly ?string $action,
        private readonly ?RepeaterAction $repeaterAction,
    ) {
    }

    /** @internal */
    public static function notSubmitted(): self
    {
        return new self(SubmissionStatus::NotSubmitted, FormState::empty(), null, null, null, null);
    }

    /** @internal */
    public static function rejected(Rejection $rejection, FormState $state): self
    {
        return new self(SubmissionStatus::Rejected, $state, null, $rejection, null, null);
    }

    /** @internal */
    public static function repeaterAction(RepeaterAction $action, FormState $state): self
    {
        return new self(SubmissionStatus::Action, $state, null, null, null, $action);
    }

    /** @internal */
    public static function invalid(FormState $state, string $action): self
    {
        return new self(SubmissionStatus::Invalid, $state, null, null, $action, null);
    }

    /** @internal */
    public static function valid(FormState $state, ValidatedData $data, string $action): self
    {
        return new self(SubmissionStatus::Valid, $state, $data, null, $action, null);
    }

    public function status(): SubmissionStatus
    {
        return $this->status;
    }

    public function isSubmitted(): bool
    {
        return $this->status !== SubmissionStatus::NotSubmitted;
    }

    public function isValid(): bool
    {
        return $this->status === SubmissionStatus::Valid;
    }

    /** @throws NotValidException when the submission is not valid */
    public function data(): ValidatedData
    {
        if ($this->data === null) {
            throw new NotValidException('The submission is ' . $this->status->value . ': there is no validated data.');
        }

        return $this->data;
    }

    public function errors(): ErrorBag
    {
        return $this->state->errors();
    }

    /** State to render the form again with (values, errors, notice). */
    public function state(): FormState
    {
        return $this->state;
    }

    public function rejection(): ?Rejection
    {
        return $this->rejection;
    }

    /** Name of the submit action used ("salvar", "rascunho"...), for Valid and Invalid results. */
    public function action(): ?string
    {
        return $this->action;
    }

    public function repeaterActionPerformed(): ?RepeaterAction
    {
        return $this->repeaterAction;
    }
}