--
-- PostgreSQL database dump
--

\restrict c3nSzTswdwfGDYkwmZw3UDKmhFHcA0s97DL48zcpk88e4CCovD8XD3zYpumjJVY

-- Dumped from database version 17.11
-- Dumped by pg_dump version 17.11

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: set_updated_at(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.set_updated_at() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: amenities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.amenities (
    code character varying(20) NOT NULL,
    name character varying(60) NOT NULL,
    sort_order smallint NOT NULL
);


--
-- Name: availability_windows; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.availability_windows (
    id bigint NOT NULL,
    venue_id bigint NOT NULL,
    mode character varying(20) NOT NULL,
    start_hour smallint NOT NULL,
    end_hour smallint NOT NULL,
    capacity smallint NOT NULL,
    price numeric(8,2) NOT NULL,
    min_hours smallint DEFAULT 2 NOT NULL,
    CONSTRAINT availability_windows_capacity_check CHECK ((capacity > 0)),
    CONSTRAINT availability_windows_hours_check CHECK (((start_hour >= 0) AND (end_hour <= 24) AND (start_hour < end_hour))),
    CONSTRAINT availability_windows_min_hours_check CHECK (((min_hours > 0) AND (min_hours <= (end_hour - start_hour)))),
    CONSTRAINT availability_windows_mode_check CHECK (((mode)::text = ANY ((ARRAY['seats'::character varying, 'exclusive'::character varying])::text[]))),
    CONSTRAINT availability_windows_price_check CHECK ((price > (0)::numeric))
);


--
-- Name: availability_windows_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.availability_windows ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.availability_windows_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: companies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.companies (
    nip character(10) NOT NULL,
    name character varying(120) NOT NULL,
    CONSTRAINT companies_nip_check CHECK ((nip ~ '^[0-9]{10}$'::text))
);


--
-- Name: host_applications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.host_applications (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    phone character varying(20) NOT NULL,
    company_nip character(10) NOT NULL,
    venue_name character varying(120) NOT NULL,
    venue_type character varying(20) NOT NULL,
    street character varying(120) NOT NULL,
    building_number character varying(10) NOT NULL,
    unit_number character varying(10),
    postal_code character(6) NOT NULL,
    city character varying(80) NOT NULL,
    message text NOT NULL,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    decided_at timestamp with time zone,
    CONSTRAINT host_applications_postal_code_check CHECK ((postal_code ~ '^[0-9]{2}-[0-9]{3}$'::text)),
    CONSTRAINT host_applications_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'approved'::character varying, 'rejected'::character varying])::text[])))
);


--
-- Name: host_applications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.host_applications ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.host_applications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: login_attempts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.login_attempts (
    id bigint NOT NULL,
    email character varying(255) NOT NULL,
    ip_address inet NOT NULL,
    attempted_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: login_attempts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.login_attempts ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.login_attempts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: purposes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.purposes (
    code character varying(20) NOT NULL,
    name character varying(60) NOT NULL,
    sort_order smallint NOT NULL
);


--
-- Name: reservations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reservations (
    id bigint NOT NULL,
    venue_id bigint NOT NULL,
    mode character varying(20) NOT NULL,
    purpose character varying(20) NOT NULL,
    reservation_date date NOT NULL,
    start_hour smallint NOT NULL,
    end_hour smallint NOT NULL,
    seats smallint,
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    user_id bigint NOT NULL,
    CONSTRAINT reservations_hours_check CHECK (((start_hour >= 0) AND (end_hour <= 24) AND (start_hour < end_hour))),
    CONSTRAINT reservations_mode_check CHECK (((mode)::text = ANY ((ARRAY['seats'::character varying, 'exclusive'::character varying])::text[]))),
    CONSTRAINT reservations_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'accepted'::character varying, 'rejected'::character varying, 'cancelled'::character varying, 'expired'::character varying])::text[])))
);


--
-- Name: reservations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.reservations ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.reservations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    first_name character varying(60) NOT NULL,
    last_name character varying(60) NOT NULL,
    email character varying(255) NOT NULL,
    password_hash character varying(255) NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    is_host boolean DEFAULT false NOT NULL,
    is_admin boolean DEFAULT false NOT NULL,
    blocked_at timestamp with time zone,
    last_seen_at timestamp with time zone
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: venue_amenities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.venue_amenities (
    venue_id bigint NOT NULL,
    amenity character varying(20) NOT NULL,
    note character varying(100)
);


--
-- Name: venue_photos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.venue_photos (
    id bigint NOT NULL,
    venue_id bigint NOT NULL,
    path character varying(255) NOT NULL,
    "position" smallint NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT venue_photos_position_check CHECK (("position" > 0))
);


--
-- Name: venue_photos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.venue_photos ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.venue_photos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: venue_purposes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.venue_purposes (
    venue_id bigint NOT NULL,
    purpose character varying(20) NOT NULL
);


--
-- Name: venue_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.venue_types (
    code character varying(20) NOT NULL,
    name character varying(60) NOT NULL,
    sort_order smallint NOT NULL
);


--
-- Name: venues; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.venues (
    id bigint NOT NULL,
    host_id bigint NOT NULL,
    name character varying(120) NOT NULL,
    type character varying(20),
    street character varying(120),
    building_number character varying(10),
    unit_number character varying(10),
    postal_code character(6),
    city character varying(80),
    district character varying(80),
    latitude numeric(9,6),
    longitude numeric(9,6),
    description text,
    entry_mode character varying(10) DEFAULT 'staff'::character varying NOT NULL,
    entry_instructions text,
    status character varying(20) DEFAULT 'draft'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    reel_path character varying(255),
    CONSTRAINT venues_complete_check CHECK ((((status)::text = 'draft'::text) OR ((type IS NOT NULL) AND (street IS NOT NULL) AND (building_number IS NOT NULL) AND (postal_code IS NOT NULL) AND (city IS NOT NULL) AND (latitude IS NOT NULL) AND (longitude IS NOT NULL) AND (description IS NOT NULL)))),
    CONSTRAINT venues_coordinates_check CHECK ((((latitude >= ('-90'::integer)::numeric) AND (latitude <= (90)::numeric)) AND ((longitude >= ('-180'::integer)::numeric) AND (longitude <= (180)::numeric)))),
    CONSTRAINT venues_entry_mode_check CHECK (((entry_mode)::text = ANY ((ARRAY['staff'::character varying, 'key'::character varying])::text[]))),
    CONSTRAINT venues_postal_code_check CHECK ((postal_code ~ '^[0-9]{2}-[0-9]{3}$'::text)),
    CONSTRAINT venues_status_check CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'pending'::character varying, 'published'::character varying, 'rejected'::character varying])::text[])))
);


--
-- Name: venues_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.venues ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.venues_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: window_days; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.window_days (
    window_id bigint NOT NULL,
    weekday smallint NOT NULL,
    CONSTRAINT window_days_weekday_check CHECK (((weekday >= 1) AND (weekday <= 7)))
);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: amenities; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.amenities (code, name, sort_order) FROM stdin;
wifi	Wi-Fi	1
sockets	Gniazdka	2
daylight	Duże okno	3
projector	Rzutnik	4
coffee	Ekspres do kawy	5
\.


--
-- Data for Name: availability_windows; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.availability_windows (id, venue_id, mode, start_hour, end_hour, capacity, price, min_hours) FROM stdin;
1	1	exclusive	10	16	25	160.00	2
2	1	seats	9	15	10	15.00	2
3	2	exclusive	9	21	20	150.00	2
4	2	seats	18	22	12	15.00	2
5	3	seats	8	16	8	20.00	2
6	4	exclusive	10	17	24	180.00	2
7	5	exclusive	10	18	12	140.00	2
8	5	seats	9	17	8	16.00	2
\.


--
-- Data for Name: companies; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.companies (nip, name) FROM stdin;
6762481035	Witraż Anna Kowalska
9452217760	Echo Studio sp. z o.o.
6772395108	Księgarnia Strona s.c.
\.


--
-- Data for Name: host_applications; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.host_applications (id, user_id, phone, company_nip, venue_name, venue_type, street, building_number, unit_number, postal_code, city, message, status, created_at, decided_at) FROM stdin;
1	5	+48 601 234 567	6762481035	Pracownia Szkła Witraż	workshop	ul. Józefińska	12	\N	30-529	Kraków	Prowadzę pracownię witrażu w Podgórzu. Od poniedziałku do środy po 16:00 pracownia stoi pusta – chcę ją udostępniać na warsztaty, sesje zdjęciowe i spotkania do 10 osób.	pending	2026-12-17 21:26:51.515955+00	\N
2	6	+48 512 880 341	9452217760	Studio Nagrań Echo	studio	ul. Grzegórzecka	21	\N	31-532	Kraków	Studio nagrań z salą 40 m². W weekendy do 14:00 stoi wolne – na podcasty, sesje i małe szkolenia.	pending	2026-12-17 06:26:51.515955+00	\N
3	7	+48 698 117 402	6772395108	Księgarnia Strona	bookstore	ul. Miodowa	9	\N	31-055	Kraków	Po 19:00 księgarnia jest zamknięta. Chcemy wynajmować antresolę na spotkania autorskie i kluby książki.	pending	2026-12-16 16:26:51.515955+00	\N
\.


--
-- Data for Name: login_attempts; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.login_attempts (id, email, ip_address, attempted_at) FROM stdin;
\.


--
-- Data for Name: purposes; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.purposes (code, name, sort_order) FROM stdin;
work	Praca	1
meetings	Spotkania i szkolenia	2
shoots	Sesje foto i wideo	3
events	Kameralne wydarzenia	4
\.


--
-- Data for Name: reservations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.reservations (id, venue_id, mode, purpose, reservation_date, start_hour, end_hour, seats, status, created_at, updated_at, user_id) FROM stdin;
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, first_name, last_name, email, password_hash, created_at, is_host, is_admin, blocked_at, last_seen_at) FROM stdin;
1	Administrator	PoGodzinach	admin@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	t	\N	2026-12-17 22:26:51.510854+00
2	Piotr	Nowak	piotr.nowak@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	t	f	\N	2026-12-17 18:26:51.510854+00
3	Tomasz	Wrona	tomasz.wrona@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	t	f	\N	2026-12-16 23:26:51.510854+00
4	Joanna	Wrona	joanna.wrona@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	t	f	\N	2026-12-15 23:26:51.510854+00
5	Anna	Kowalska	anna.kowalska@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	f	\N	2026-12-17 21:26:51.510854+00
6	Paweł	Kruk	pawel.kruk@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	f	\N	2026-12-17 06:26:51.510854+00
7	Monika	Sowa	monika.sowa@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	f	\N	2026-12-16 16:26:51.510854+00
8	Marta	Zielińska	marta.zielinska@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	f	\N	2026-12-16 23:26:51.510854+00
9	Tomasz	Wójcik	tomasz.wojcik@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	f	\N	2026-12-16 18:26:51.510854+00
10	Adam	Nowicki	adam.nowicki@example.com	$2y$10$PxIyDmL9ZrN28lJcLU6H4uY5ZS1LdbLGPMAXYv/EXmUhVMi.r8CHq	2026-12-17 23:26:51.510854	f	f	2026-12-07 23:26:51.510854+00	2026-12-06 23:26:51.510854+00
\.


--
-- Data for Name: venue_amenities; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.venue_amenities (venue_id, amenity, note) FROM stdin;
1	daylight	dobre światło do zdjęć
1	sockets	przy stołach
1	wifi	hasło w instrukcji po akceptacji
2	coffee	do dyspozycji najemców
2	projector	na spotkania i szkolenia
2	sockets	przy każdym miejscu
2	wifi	hasło w instrukcji po akceptacji
3	sockets	przy oknach
3	wifi	hasło w instrukcji po akceptacji
4	projector	ekran na ścianie z cegły
4	wifi	\N
5	daylight	okna na dwie strony
5	sockets	przy dużym stole
5	wifi	\N
\.


--
-- Data for Name: venue_photos; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.venue_photos (id, venue_id, path, "position", created_at) FROM stdin;
\.


--
-- Data for Name: venue_purposes; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.venue_purposes (venue_id, purpose) FROM stdin;
1	shoots
1	meetings
1	work
2	events
2	meetings
2	work
3	meetings
3	work
4	events
4	meetings
5	shoots
5	work
\.


--
-- Data for Name: venue_types; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.venue_types (code, name, sort_order) FROM stdin;
cafe	Kawiarnia	1
bar	Bar	2
restaurant	Restauracja	3
workshop	Pracownia	4
studio	Studio	5
bookstore	Księgarnia z kawiarnią	6
gallery	Galeria	7
\.


--
-- Data for Name: venues; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.venues (id, host_id, name, type, street, building_number, unit_number, postal_code, city, district, latitude, longitude, description, entry_mode, entry_instructions, status, created_at, updated_at, reel_path) FROM stdin;
1	2	Bar Lampion	bar	ul. Szpitalna	9	\N	31-024	Kraków	Stare Miasto	50.062300	19.934300	Bar z lampami nad długim stołem i ceglaną ścianą. Do popołudnia, zanim zaczyna się wieczorna obsługa, sala jest cicha i jasna, a w niedziele można ją wynająć na wyłączność, np. na sesję zdjęciową.	key	Klucz odbierzesz w sklepie obok.	published	2026-10-18 23:26:51.511535+00	2026-12-17 23:26:51.511535+00	\N
2	2	Kawiarnia Ziarno	cafe	ul. Estery	8	\N	31-056	Kraków	Kazimierz	50.051200	19.946600	Kameralna kawiarnia na Kazimierzu z długim dębowym stołem, ceglaną ścianą i oknem na podwórko. Wieczorami, gdy kończymy obsługę gości, oddajemy salę do cichej pracy, a w poniedziałki – gdy kawiarnia jest nieczynna – cały lokal na wyłączność.	staff	\N	published	2026-11-02 23:26:51.511535+00	2026-12-17 23:26:51.511535+00	\N
3	3	Kawiarnia Pod Zegarem	cafe	ul. Długa	15	\N	31-147	Kraków	Kleparz	50.066800	19.942000	Jasna kawiarnia z dużym zegarem nad barem i stołami przy oknach. Od rana do popołudnia jest tu miejsce do cichej pracy i krótkich spotkań.	staff	\N	published	2026-11-17 23:26:51.511535+00	2026-12-17 23:26:51.511535+00	\N
4	2	Piwnica Lampion	bar	ul. Szewska	14	\N	31-009	Kraków	Stare Miasto	50.062000	19.934500	Ceglana piwnica pod Barem Lampion z długimi stołami i nagłośnieniem. Od poniedziałku do czwartku, przed wieczornym otwarciem, można ją wynająć na spotkania i kameralne wydarzenia.	staff	\N	pending	2026-12-17 18:26:51.511535+00	2026-12-17 23:26:51.511535+00	\N
5	4	Atelier Len	studio	ul. Krakowska	30	\N	31-062	Kraków	Kazimierz	50.048000	19.942000	Pracownia krawiecka z dużym stołem, manekinami i oknami na dwie strony. W tygodniu miejsca do pracy przy stole, w soboty cała pracownia na sesje zdjęciowe.	key	Kod do domofonu dostaniesz po akceptacji rezerwacji.	pending	2026-12-17 05:26:51.511535+00	2026-12-17 23:26:51.511535+00	\N
\.


--
-- Data for Name: window_days; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.window_days (window_id, weekday) FROM stdin;
1	7
2	1
2	2
2	3
2	4
2	5
3	1
4	2
4	3
4	4
4	5
5	1
5	2
5	3
5	4
5	5
5	6
6	1
6	2
6	3
6	4
7	6
8	1
8	2
8	3
8	4
8	5
\.


--
-- Name: availability_windows_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.availability_windows_id_seq', 8, true);


--
-- Name: host_applications_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.host_applications_id_seq', 3, true);


--
-- Name: login_attempts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.login_attempts_id_seq', 1, false);


--
-- Name: reservations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.reservations_id_seq', 1, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 10, true);


--
-- Name: venue_photos_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.venue_photos_id_seq', 1, false);


--
-- Name: venues_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.venues_id_seq', 5, true);


--
-- Name: amenities amenities_name_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.amenities
    ADD CONSTRAINT amenities_name_key UNIQUE (name);


--
-- Name: amenities amenities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.amenities
    ADD CONSTRAINT amenities_pkey PRIMARY KEY (code);


--
-- Name: availability_windows availability_windows_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.availability_windows
    ADD CONSTRAINT availability_windows_pkey PRIMARY KEY (id);


--
-- Name: companies companies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_pkey PRIMARY KEY (nip);


--
-- Name: host_applications host_applications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.host_applications
    ADD CONSTRAINT host_applications_pkey PRIMARY KEY (id);


--
-- Name: login_attempts login_attempts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.login_attempts
    ADD CONSTRAINT login_attempts_pkey PRIMARY KEY (id);


--
-- Name: purposes purposes_name_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purposes
    ADD CONSTRAINT purposes_name_key UNIQUE (name);


--
-- Name: purposes purposes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purposes
    ADD CONSTRAINT purposes_pkey PRIMARY KEY (code);


--
-- Name: reservations reservations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_pkey PRIMARY KEY (id);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: venue_amenities venue_amenities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_amenities
    ADD CONSTRAINT venue_amenities_pkey PRIMARY KEY (venue_id, amenity);


--
-- Name: venue_photos venue_photos_path_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_photos
    ADD CONSTRAINT venue_photos_path_key UNIQUE (path);


--
-- Name: venue_photos venue_photos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_photos
    ADD CONSTRAINT venue_photos_pkey PRIMARY KEY (id);


--
-- Name: venue_purposes venue_purposes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_purposes
    ADD CONSTRAINT venue_purposes_pkey PRIMARY KEY (venue_id, purpose);


--
-- Name: venue_types venue_types_name_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_types
    ADD CONSTRAINT venue_types_name_key UNIQUE (name);


--
-- Name: venue_types venue_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_types
    ADD CONSTRAINT venue_types_pkey PRIMARY KEY (code);


--
-- Name: venues venues_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venues
    ADD CONSTRAINT venues_pkey PRIMARY KEY (id);


--
-- Name: venues venues_reel_path_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venues
    ADD CONSTRAINT venues_reel_path_key UNIQUE (reel_path);


--
-- Name: window_days window_days_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.window_days
    ADD CONSTRAINT window_days_pkey PRIMARY KEY (window_id, weekday);


--
-- Name: availability_windows_venue_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX availability_windows_venue_id_idx ON public.availability_windows USING btree (venue_id);


--
-- Name: host_applications_company_nip_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX host_applications_company_nip_idx ON public.host_applications USING btree (company_nip);


--
-- Name: host_applications_one_pending; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX host_applications_one_pending ON public.host_applications USING btree (user_id) WHERE ((status)::text = 'pending'::text);


--
-- Name: login_attempts_email_ip_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX login_attempts_email_ip_idx ON public.login_attempts USING btree (email, ip_address, attempted_at);


--
-- Name: reservations_status_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_status_idx ON public.reservations USING btree (status);


--
-- Name: reservations_user_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_user_id_idx ON public.reservations USING btree (user_id);


--
-- Name: reservations_venue_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reservations_venue_id_idx ON public.reservations USING btree (venue_id);


--
-- Name: users_email_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX users_email_unique ON public.users USING btree (lower((email)::text));


--
-- Name: venue_photos_venue_position_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX venue_photos_venue_position_idx ON public.venue_photos USING btree (venue_id, "position");


--
-- Name: venues_host_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX venues_host_id_idx ON public.venues USING btree (host_id);


--
-- Name: venues_status_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX venues_status_idx ON public.venues USING btree (status);


--
-- Name: reservations reservations_set_updated_at; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER reservations_set_updated_at BEFORE UPDATE ON public.reservations FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();


--
-- Name: venues venues_set_updated_at; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER venues_set_updated_at BEFORE UPDATE ON public.venues FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();


--
-- Name: availability_windows availability_windows_venue_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.availability_windows
    ADD CONSTRAINT availability_windows_venue_id_fkey FOREIGN KEY (venue_id) REFERENCES public.venues(id) ON DELETE CASCADE;


--
-- Name: host_applications host_applications_company_nip_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.host_applications
    ADD CONSTRAINT host_applications_company_nip_fkey FOREIGN KEY (company_nip) REFERENCES public.companies(nip) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: host_applications host_applications_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.host_applications
    ADD CONSTRAINT host_applications_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: host_applications host_applications_venue_type_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.host_applications
    ADD CONSTRAINT host_applications_venue_type_fkey FOREIGN KEY (venue_type) REFERENCES public.venue_types(code) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: reservations reservations_purpose_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_purpose_fkey FOREIGN KEY (purpose) REFERENCES public.purposes(code) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: reservations reservations_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: reservations reservations_venue_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_venue_id_fkey FOREIGN KEY (venue_id) REFERENCES public.venues(id) ON DELETE CASCADE;


--
-- Name: venue_amenities venue_amenities_amenity_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_amenities
    ADD CONSTRAINT venue_amenities_amenity_fkey FOREIGN KEY (amenity) REFERENCES public.amenities(code) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: venue_amenities venue_amenities_venue_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_amenities
    ADD CONSTRAINT venue_amenities_venue_id_fkey FOREIGN KEY (venue_id) REFERENCES public.venues(id) ON DELETE CASCADE;


--
-- Name: venue_photos venue_photos_venue_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_photos
    ADD CONSTRAINT venue_photos_venue_id_fkey FOREIGN KEY (venue_id) REFERENCES public.venues(id) ON DELETE CASCADE;


--
-- Name: venue_purposes venue_purposes_purpose_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_purposes
    ADD CONSTRAINT venue_purposes_purpose_fkey FOREIGN KEY (purpose) REFERENCES public.purposes(code) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: venue_purposes venue_purposes_venue_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venue_purposes
    ADD CONSTRAINT venue_purposes_venue_id_fkey FOREIGN KEY (venue_id) REFERENCES public.venues(id) ON DELETE CASCADE;


--
-- Name: venues venues_host_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venues
    ADD CONSTRAINT venues_host_id_fkey FOREIGN KEY (host_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: venues venues_type_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.venues
    ADD CONSTRAINT venues_type_fkey FOREIGN KEY (type) REFERENCES public.venue_types(code) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: window_days window_days_window_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.window_days
    ADD CONSTRAINT window_days_window_id_fkey FOREIGN KEY (window_id) REFERENCES public.availability_windows(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--

\unrestrict c3nSzTswdwfGDYkwmZw3UDKmhFHcA0s97DL48zcpk88e4CCovD8XD3zYpumjJVY

