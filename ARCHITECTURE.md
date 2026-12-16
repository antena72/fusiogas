# Fusiogas Architecture

```mermaid
flowchart TB
    users["Web users"]

    subgraph edge["Public web entry points"]
        public["Public site<br/>form_inscripcion_video.php<br/>root registration pages"]
        promoter["Promoter portal<br/>/curso"]
        admin["Administration portal<br/>/admin"]
    end

    subgraph presentation["PHP presentation and services"]
        youtube["YouTube embed"]
        registration["Enrollment workflows"]
        promoterServices["Promoter workflows<br/>courses, attendance, forms"]
        adminServices["Administrative workflows<br/>courses, enrollments, exams,<br/>promoters, tools, reports"]
        qr["QR generation<br/>/qr/phpqrcode"]
        pdf["PDF / credentials<br/>FPDF"]
    end

    subgraph auth["Session and access control"]
        publicFlow["Public enrollment"]
        promoterAuth["Promoter login<br/>fusiogas_promotores"]
        adminAuth["Administrator login + reCAPTCHA<br/>fusiogas_usuarios"]
        sessions["PHP sessions"]
    end

    subgraph data["MySQL database"]
        core["Shared records<br/>fusiogas_capacitacion<br/>fusiogas_cursos<br/>distribuidores / localidades"]
        accounts["Access records<br/>fusiogas_promotores<br/>fusiogas_usuarios"]
        exams["Exams and questions"]
        maygas["Maygas practical scheduling<br/>maygas_espacios<br/>maygas_horarios<br/>maygas_reservas_practico"]
        tools["Tools and workshop processes"]
    end

    subgraph files["Server file areas"]
        uploads["Uploads and photos"]
        generated["Generated QR codes and PDFs"]
        backups["Excel / data backups"]
        static["HTML, CSS, JavaScript and images"]
    end

    users --> public
    users --> promoter
    users --> admin

    public --> publicFlow
    public --> registration
    public --> youtube

    promoter --> promoterAuth
    promoterAuth --> sessions
    sessions --> promoterServices
    promoterServices --> registration

    admin --> adminAuth
    adminAuth --> sessions
    sessions --> adminServices

    registration --> core
    promoterServices --> core
    promoterServices --> maygas
    promoterServices --> tools
    adminServices --> core
    adminServices --> accounts
    adminServices --> exams
    adminServices --> maygas
    adminServices --> tools

    qr --> generated
    pdf --> generated
    adminServices --> qr
    adminServices --> pdf
    promoterServices --> qr
    promoterServices --> pdf

    registration --> uploads
    adminServices --> backups

    core -. "mysqli via admin/datos.php" .- dbNote["Shared DB connection"]
    dbNote --> data

    presentation --> static
```

## Runtime characteristics

- Server-rendered PHP; most pages include shared HTML and PHP fragments directly.
- One shared MySQL database is accessed with `mysqli`.
- PHP sessions provide role-specific navigation and protected page state.
- The public flow, promoter portal, and administrator portal share the same enrollment and course records.
- Maygas practical courses add schedules, venues, capacity, and reservations.
- QR codes, PDFs, photographs, and backups are handled through server-side file areas.
