# AI Usage

AI assistance was used selectively during development as a support tool — primarily for boilerplate generation, documentation drafting, and structural review. All core architecture decisions, design patterns, data modelling, and implementation logic were reasoned through and written manually.

## Role of AI in This Project

The project architecture, feature scope, and implementation approach were defined independently before any AI assistance was involved. AI was treated similarly to how a developer might use a linter, a reference document, or a second pair of eyes — useful for reducing repetitive work, not for making decisions.

## Specific Areas Where AI Assisted

**Boilerplate and scaffolding**
Standard Laravel files such as migrations, form request structures, and Blade layout scaffolding were drafted with AI assistance to reduce time spent on repetitive syntax. All generated output was reviewed, adjusted, and integrated manually.

**Documentation**
Initial drafts of `README.md` and `ARCHITECTURE.md` were produced with AI support and then rewritten to accurately reflect the actual implementation, setup steps, and design rationale.

**Structural suggestions**
When exploring how to keep question type logic consistent across controllers, AI was consulted as a sounding board. The decision to implement the `QuestionTypeHandler` interface and the `StoresQuestionOptions` trait was made independently; AI was used to help draft the initial class outlines once the structure was already decided.

**Review and corrections**
AI was occasionally used to check validation rules, review test case coverage, and catch obvious oversights — comparable to a code review pass.

## What AI Did Not Do

- AI did not design the data model or define table relationships.
- AI did not determine how quiz scoring, answer normalisation, or the handler dispatch pattern should work.
- AI did not make decisions about project scope, constraints, or trade-offs.
- AI did not introduce any third-party packages, admin panel frameworks, or authentication libraries. The stack was kept intentionally close to core Laravel.
- AI did not write tests end-to-end. Test cases were planned manually to reflect the actual behaviour being verified.

## Human Decisions That Shaped the Project
 
The following decisions involved genuine problem-solving and were made independently:
 
- **Centralising question type behaviour behind an interface.** The core problem was that five question types each needed their own validation, storage, scoring, and rendering logic. Scattering that logic across controllers with `if/else` chains would have made the codebase fragile. The decision to enforce a `QuestionTypeHandler` contract and resolve handlers through the `QuestionType` model was made to keep controllers type-agnostic and to make future question types additive rather than disruptive.
 
- **Extracting shared option logic into a trait.** Binary, single choice, and multiple choice all operate on options, but differ in how many are allowed and how correctness is defined. Rather than duplicating the option-handling code or forcing it into a base class, the decision was to isolate the reusable behaviour into `StoresQuestionOptions` and compose it only where needed.
 
- **Defining how multiple choice scoring should work.** Partial credit scoring introduces ambiguity around edge cases. The deliberate choice to use exact-match scoring — where the selected set must precisely equal the correct set — was made to keep the evaluation logic deterministic and easy to test.
 
- **Designing a stable identity for unauthenticated users.** The profile page needed to group attempts across sessions without real accounts. The solution was to generate a UUID-backed guest email on first login and persist it in the session, giving unauthenticated users a consistent identity for the lifetime of their session without introducing a users table or authentication layer.
 
- **Delegating answer view selection to the handler.** Instead of writing conditional rendering logic in Blade templates, the decision to have each handler declare its own answer partial via `answerView()` meant that the quiz attempt view stays completely decoupled from question type details. Adding a new question type requires no changes to the shared view.
 
- **Using a database transaction for attempt submission.** Quiz submission involves creating an attempt record, iterating over every question, scoring each answer, and updating the attempt summary. Wrapping this in a transaction was a deliberate choice to ensure the database never holds a partially-scored attempt if something fails mid-loop.
 
These decisions reflect considered trade-offs made while solving the actual implementation problems, not configuration or setup choices.

## Validation

The implementation was verified using:

```bash
php artisan test
```

```bash
./vendor/bin/pint --test
```

Test coverage includes admin quiz and question management, all supported question types, user quiz submission and scoring, fake login and logout behaviour, and profile history display.

## Summary

AI was a productivity tool on this project, not a co-author. The architecture is standard Laravel MVC, the handler pattern reflects a deliberate design choice, and the codebase is written to be readable and maintainable by a junior Laravel developer. Any part of the implementation can be explained and defended without reference to how it was drafted.
