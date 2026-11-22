# Blossom Clinic testing workspace

Use the two folders for different purposes:

| Folder | Git branch | Database | Local URL |
| --- | --- | --- | --- |
| `C:\Users\HP\Documents\Blossom Clinic` | `main` | Blossom Clinic Singapore (production) | `http://127.0.0.1:8000` |
| `C:\Users\HP\Documents\Blossom-Clinic-Testing` | `testing` | Blossom Clinic Test | `http://127.0.0.1:8001` |

Open the testing folder through **VS Code → File → Open Folder**. Check that the branch label at the bottom left says `testing`. Use **Ctrl+Shift+B** there to start the test site with PHP 8.3. The testing `.env` selects the separate Supabase Test database and is ignored by Git.

The Test project has the same application schema and Laravel migration history as production, but no real patient, appointment, payment, or QR records were copied. Use only fictitious data when testing.

The testing `.env` writes mail to local logs and has no live payment, Google OAuth, or clinic IoT credentials. Configure separate sandbox credentials only when a specific integration needs testing.

## Saving and releasing changes

1. Make changes and test them in this folder on port 8001.
2. Commit and push the `testing` branch to GitHub. This does not change `main` or a manually deployed public website.
3. Review the changes, then merge `testing` into `main`.
4. After a PHP hosting service is chosen, keep its auto deploy setting **Off**. Deploy the approved `main` commit manually from that hosting dashboard.

A Git branch isolates code. The separate Supabase project and `.env` isolate database writes. Do not paste production passwords or patient data into this workspace.
