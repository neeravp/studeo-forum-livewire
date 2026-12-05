<?php

declare(strict_types=1);

use Studeo\Check\Engine\RuleSet;
use Studeo\Check\Profiles\Cap1Rules;
use Studeo\Check\Rules\Laravel\NoDtoInLivewireState;
use Studeo\Forum\Support\InputData;
use Studeo\Forum\Support\OutputData;

if (! class_exists(ForumLivewireCheckRules::class, false)) {
    final class ForumLivewireCheckRules
    {
        public function rules(): RuleSet
        {
            return Cap1Rules::make()->rules()->merge(
                RuleSet::of(
                    NoDtoInLivewireState::options(
                        inputBase: InputData::class,
                        outputBase: OutputData::class,
                    ),
                ),
            );
        }
    }
}

return ForumLivewireCheckRules::class;
