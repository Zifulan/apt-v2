# APT Fonts

Lets an administrator choose the font used by the apt-v2 design (Settings, APT Fonts) without editing any theme file.

- By default the font applies only in the private preview (apt-v2 shown while another design is live). A second setting applies it to everyone while apt-v2 is showing.
- Seven choices: the current Outfit, Source Serif 4 + Source Sans 3, Public Sans, Arvo + Source Sans 3, Zilla Slab + Source Sans 3, Arial + Times New Roman, and American Typewriter headings (Apple devices only).
- The font files are in `fonts/` and are served from the website itself (SIL Open Font License, see `licenses/`).
- An administrator can try a choice without saving with `?apt_font=arvo` (also `zilla`, `a`, `b`, `system`, `typewriter`).
- Uninstalling removes the two saved options.

Install: zip the `apt-fonts` folder and upload it under Plugins, Add New.
