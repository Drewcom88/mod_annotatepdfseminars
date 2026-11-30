# Copy Reactions into this module rather than depend on Forum Reactions

Seminar reading lets people react to Annotations and Replies with the same eight Reaction types, chips and picker as the Forum Reactions plugin ([`local_postreactions`](https://github.com/Drewcom88/moodle-local_postreactions)). We copy that design and code into this module instead of requiring `local_postreactions` or extracting a shared library plugin. Each plugin then installs, upgrades and is backed up on its own. A site can run either one without the other, and neither has to coordinate releases. The cost is a small amount of duplicated code: a fix to Reactions in one plugin has to be ported to the other by hand, and the two may drift apart over time.

## Considered options

- **Depend on `local_postreactions`**: rejected because it would force sites to install a forum plugin to use a reading activity, and would tie this module to that plugin's data model, which is keyed to forum posts.
- **Extract a shared library plugin**: rejected for now because it means three plugins to install and release for a small amount of shared code. We'll revisit this if a third consumer appears.
