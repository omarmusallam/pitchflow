<x-legal-layout title="Privacy">
    <p>This page explains which data {{ platform_settings()->app_name }} keeps and why.</p>

    <h2>Account data</h2>
    <p>We store your name, email address and an encrypted form of your password, so that you can sign in and receive the messages you need.</p>

    <h2>Data about your clients</h2>
    <p>You decide which clients, proposals, prices and notes you enter. We store them to provide the service to you. You are responsible for being allowed to use the data of your clients.</p>

    <h2>Public proposal pages</h2>
    <p>Everyone who has the link of a sent proposal can read it. We record when it is opened for the first time, the answer, the name of the person who answered, and a reason if one was given. The sender sees this information.</p>

    <h2>Email</h2>
    <p>Proposals and notifications are delivered through an email provider, which processes the address and the message for that purpose.</p>

    <h2>Proposal assistant</h2>
    <p>If you use the assistant, the text you enter is sent to an external AI provider to write the draft. Nothing is sent unless you use it. Do not enter passwords or confidential data.</p>

    <h2>Cookies</h2>
    <p>We use only the cookies that are needed to sign in and to protect forms. There are no advertising or tracking cookies.</p>

    <h2>Deleting your data</h2>
    <p>Archived clients and proposals stay in your account until you delete the account. Deleting your account in the profile page removes your workspace, clients and proposals.</p>

    <h2>Contact</h2>
    <p>
        @if (platform_settings()->support_email)
            Write to {{ platform_settings()->support_email }}.
        @else
            Contact the operator of this website.
        @endif
    </p>
</x-legal-layout>
