# Identity and Access Management

## 1. Identity Model

The platform distinguishes between a real-world individual and a
platform authentication account.

- `people` represents individuals.
- `users` represents authentication accounts.
- `user_profiles` stores optional contact and profile information.
- `user_account_status_history` records account lifecycle transitions.

A person may exist without a platform account.

An account may be linked to one person. A person may be linked to
at most one account under the current identity policy.

## 2. Account Lifecycle

Supported account statuses:

- `pending_activation`
- `active`
- `suspended`
- `deactivated`

Status transitions must be performed through authorized application
workflows and recorded in `user_account_status_history`.

Status history is append-only.

## 3. Identity and Authorization Separation

A person's institutional affiliation or appointment does not
automatically grant platform permissions.

Authentication, institutional identity, organizational membership,
appointments and system authorization remain separate concerns.

## 4. Data Retention

Referenced identity records must not be casually hard-deleted.

Account deactivation and suspension must preserve identity and
historical records.

Account-to-person association is controlled by authorized provisioning
workflows, not ordinary profile editing.