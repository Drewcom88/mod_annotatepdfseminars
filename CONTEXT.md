# Seminar reading (mod_annotatepdfseminars)

A Moodle activity in which a Teacher sets one or more PDF readings and Students annotate them ahead of a seminar, discussing passages with each other in the margin.

## Language

**Activity**:
One instance of this module in a course, shown as "Seminar reading". Holds one or more Documents. Not graded.
_Avoid_: Assignment, seminar (the seminar is the class it prepares for, not the activity)

**Document**:
One PDF uploaded by the Teacher into an Activity. An Activity may hold several Documents, but a person views only one at a time: they open a Document from the Activity, and return to the Activity to open another. Once a Document has Annotations its PDF can no longer be replaced; the Teacher adds a new Document and hides the old one instead.
_Avoid_: File, reading (when meaning the uploaded object), page

**Teacher**:
A person who sets up an Activity and uploads its Documents. Takes part in the discussion on the same terms as Students — writing Annotations, Replies (including on Students' comments) and Reactions — and can additionally delete anyone's.
_Avoid_: Tutor, instructor, lecturer

**Student**:
A person who reads Documents and annotates them.

**Annotation**:
A person's mark on a Document, together with their comment on it. Its mark is either a Highlight or an Area, and the comment is required: there are no bare marks. Everyone in the Activity can see it, reply to it and react to it, always under its author's name.
_Avoid_: Note, highlight (when meaning the whole Annotation rather than its mark)

**Highlight**:
The mark of an Annotation made by selecting a passage of text.

**Area**:
The mark of an Annotation made by drawing a box on a page, for figures, tables or text that cannot be selected.

**Reply**:
A response to an Annotation or to another Reply. Replies nest, forming a thread under the Annotation.

**Reaction**:
One person's choice of one Reaction type on one Annotation or Reply. The same fixed set of eight Reaction types and the same chip display as Forum Reactions.
_Avoid_: Like, vote, emoji comment

**Comment**:
The plain text an author writes in an Annotation or Reply. Links in it become clickable; there is no other formatting.

**Teacher badge**:
The small label marking Annotations and Replies written by a Teacher, so Students can pick out prompts and feedback in a busy thread.

**Closing date**:
An optional date after which an Activity's Annotations, Replies and Reactions can no longer be added, edited or deleted. Everything stays visible.

**Deleted placeholder**:
What remains when an Annotation or Reply that has Replies is deleted: its content is gone, but its place in the thread is kept so the Replies beneath it survive.

## Relationships

- An **Activity** has one or more **Documents**
- A **Document** has zero or more **Annotations**
- An **Annotation** has exactly one mark: a **Highlight** or an **Area**
- An **Annotation** has zero or more **Replies**; a **Reply** has zero or more **Replies**
- **Annotations** and **Replies** each have zero or more **Reactions**
- All **Annotations** are visible to everyone in the **Activity**; there are no private or group-only Annotations
- An **Activity** is completed manually by the Student by default; the Teacher may instead require writing at least N **Replies**
- After the **Closing date**, the **Activity** is read-only for everyone
- Authors can edit the comments on their own **Annotations** and **Replies**, which are then shown as edited; a mark cannot be moved
- Authors can delete their own **Annotations** and **Replies**; Teachers can delete anyone's, but never edit them
- A **Deleted placeholder** has no author or content, takes no new **Replies**, and goes once nothing is left beneath it

## Example dialogue

> **Dev:** "If Bea deletes her Annotation after Carl replied, does Carl's Reply vanish?"
> **Domain expert:** "No — Bea's Annotation becomes a **Deleted placeholder** and Carl's **Reply** stays beneath it."
