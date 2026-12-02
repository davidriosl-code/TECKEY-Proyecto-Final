--
-- PostgreSQL database dump
--

\restrict 3tKRysAnbS3JxhbZkI9bbfyt2Vih2gg6uN2KKdQd54vgkt0FmSUxbjszECX9Upf

-- Dumped from database version 16.15 (Ubuntu 16.15-0ubuntu0.24.04.1)
-- Dumped by pg_dump version 16.15 (Ubuntu 16.15-0ubuntu0.24.04.1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: btree_gist; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;


--
-- Name: EXTENSION btree_gist; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION btree_gist IS 'support for indexing common datatypes in GiST';


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: access_events; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.access_events (
    id bigint NOT NULL,
    dispositivo_id integer,
    aula_id integer,
    docente_id integer,
    fingerprint_id integer,
    event_type character varying(32) NOT NULL,
    authorized smallint,
    code character varying(40) NOT NULL,
    origin character varying(12) NOT NULL,
    detail character varying(255),
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT access_events_origin_check CHECK (((origin)::text = ANY ((ARRAY['ESP32_REAL'::character varying, 'SIMULACION'::character varying])::text[])))
);


--
-- Name: access_events_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.access_events_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: access_events_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.access_events_id_seq OWNED BY public.access_events.id;


--
-- Name: access_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.access_logs (
    id integer NOT NULL,
    professor_id integer,
    professor_name character varying(160),
    fingerprint_id integer,
    classroom character varying(10) NOT NULL,
    result character varying(20) NOT NULL,
    medium character varying(12) DEFAULT 'huella'::character varying,
    reason character varying(200),
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP,
    origin character varying(20),
    device_id character varying(40)
);


--
-- Name: access_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.access_logs_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: access_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.access_logs_id_seq OWNED BY public.access_logs.id;


--
-- Name: account_activations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.account_activations (
    id bigint NOT NULL,
    user_id integer NOT NULL,
    token_hash character(64) NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL,
    used_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: account_activations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.account_activations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: account_activations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.account_activations_id_seq OWNED BY public.account_activations.id;


--
-- Name: api_nonces; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.api_nonces (
    nonce character(32) NOT NULL,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: auth_attempts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.auth_attempts (
    id bigint NOT NULL,
    scope character varying(12) NOT NULL,
    subject_hash character(64) NOT NULL,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT auth_attempts_scope_check CHECK (((scope)::text = ANY ((ARRAY['login_ip'::character varying, 'reset_ip'::character varying, 'reset_email'::character varying])::text[])))
);


--
-- Name: auth_attempts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.auth_attempts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: auth_attempts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.auth_attempts_id_seq OWNED BY public.auth_attempts.id;


--
-- Name: careers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.careers (
    id integer NOT NULL,
    code character varying(20) NOT NULL,
    name character varying(100) NOT NULL,
    area character varying(80),
    active smallint DEFAULT 1,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: careers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.careers_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: careers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.careers_id_seq OWNED BY public.careers.id;


--
-- Name: classrooms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.classrooms (
    id integer NOT NULL,
    name character varying(10) NOT NULL,
    pavilion character(1) NOT NULL,
    floor smallint NOT NULL
);


--
-- Name: classrooms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.classrooms_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: classrooms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.classrooms_id_seq OWNED BY public.classrooms.id;


--
-- Name: cycles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cycles (
    id integer NOT NULL,
    name character varying(40) NOT NULL,
    first_monday date NOT NULL,
    active smallint DEFAULT 1
);


--
-- Name: cycles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cycles_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cycles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cycles_id_seq OWNED BY public.cycles.id;


--
-- Name: device_cmds; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.device_cmds (
    id integer NOT NULL,
    aula character varying(10) NOT NULL,
    accion character varying(20) NOT NULL,
    professor_id integer,
    slot integer,
    seconds integer DEFAULT 0,
    status character varying(20) DEFAULT 'pendiente'::character varying,
    message character varying(160),
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT device_cmds_accion_check CHECK (((accion)::text = ANY ((ARRAY['registrar'::character varying, 'abrir'::character varying, 'borrar'::character varying])::text[]))),
    CONSTRAINT device_cmds_status_check CHECK (((status)::text = ANY ((ARRAY['pendiente'::character varying, 'enviado'::character varying, 'completado'::character varying, 'error'::character varying])::text[])))
);


--
-- Name: device_cmds_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.device_cmds_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: device_cmds_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.device_cmds_id_seq OWNED BY public.device_cmds.id;


--
-- Name: device_commands; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.device_commands (
    id bigint NOT NULL,
    dispositivo_id integer NOT NULL,
    command_type character varying(10) NOT NULL,
    fingerprint_id integer,
    docente_id integer,
    open_ms integer,
    status character varying(10) DEFAULT 'PENDIENTE'::character varying NOT NULL,
    attempts smallint DEFAULT 0 NOT NULL,
    result character varying(255),
    created_by integer,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT device_commands_command_type_check CHECK (((command_type)::text = ANY ((ARRAY['ENROLL'::character varying, 'DELETE'::character varying, 'OPEN'::character varying])::text[]))),
    CONSTRAINT device_commands_fingerprint_id_check CHECK (((fingerprint_id IS NULL) OR ((fingerprint_id >= 1) AND (fingerprint_id <= 300)))),
    CONSTRAINT device_commands_status_check CHECK (((status)::text = ANY ((ARRAY['PENDIENTE'::character varying, 'ENVIADO'::character varying, 'HECHO'::character varying, 'FALLIDO'::character varying])::text[])))
);


--
-- Name: device_commands_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.device_commands_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: device_commands_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.device_commands_id_seq OWNED BY public.device_commands.id;


--
-- Name: device_requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.device_requests (
    id bigint NOT NULL,
    dispositivo_id integer NOT NULL,
    request_id character varying(64) NOT NULL,
    http_status integer NOT NULL,
    response_body text NOT NULL,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: device_requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.device_requests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: device_requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.device_requests_id_seq OWNED BY public.device_requests.id;


--
-- Name: devices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.devices (
    id integer NOT NULL,
    device_id character varying(40) NOT NULL,
    classroom_id integer NOT NULL,
    name character varying(80) NOT NULL,
    ip_address character varying(45),
    status character varying(20) DEFAULT 'offline'::character varying,
    active smallint DEFAULT 1,
    last_seen timestamp(0) without time zone,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP,
    secret_ciphertext text,
    firmware character varying(40),
    wifi_rssi smallint,
    tamper_open smallint,
    templates_count integer,
    CONSTRAINT devices_status_check CHECK (((status)::text = ANY ((ARRAY['online'::character varying, 'offline'::character varying, 'error'::character varying])::text[])))
);


--
-- Name: devices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.devices_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: devices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.devices_id_seq OWNED BY public.devices.id;


--
-- Name: door_state; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.door_state (
    aula character varying(10) NOT NULL,
    state character varying(10) DEFAULT 'cerrada'::character varying,
    until_at timestamp(0) without time zone,
    by_name character varying(160),
    updated_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT door_state_state_check CHECK (((state)::text = ANY ((ARRAY['abierta'::character varying, 'cerrada'::character varying])::text[])))
);


--
-- Name: huellas_docente; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.huellas_docente (
    id integer NOT NULL,
    dispositivo_id integer NOT NULL,
    fingerprint_id integer NOT NULL,
    docente_id integer NOT NULL,
    active smallint DEFAULT 1 NOT NULL,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT huellas_docente_fingerprint_id_check CHECK (((fingerprint_id >= 1) AND (fingerprint_id <= 300)))
);


--
-- Name: huellas_docente_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.huellas_docente_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: huellas_docente_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.huellas_docente_id_seq OWNED BY public.huellas_docente.id;


--
-- Name: password_resets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_resets (
    id integer NOT NULL,
    user_id integer NOT NULL,
    token_hash character varying(64) NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL,
    used_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: password_resets_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.password_resets_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: password_resets_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.password_resets_id_seq OWNED BY public.password_resets.id;


--
-- Name: professor_subjects; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.professor_subjects (
    id integer NOT NULL,
    professor_id integer NOT NULL,
    subject_id integer NOT NULL,
    cycle smallint DEFAULT 1 NOT NULL,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: professor_subjects_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.professor_subjects_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: professor_subjects_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.professor_subjects_id_seq OWNED BY public.professor_subjects.id;


--
-- Name: professors; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.professors (
    id integer NOT NULL,
    code character varying(20),
    first_name character varying(60) NOT NULL,
    last_name character varying(80) NOT NULL,
    dni character varying(12) NOT NULL,
    email character varying(100) NOT NULL,
    career character varying(80) NOT NULL,
    specialty character varying(100),
    active smallint DEFAULT 1,
    fingerprint_id integer
);


--
-- Name: professors_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.professors_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: professors_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.professors_id_seq OWNED BY public.professors.id;


--
-- Name: requests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.requests (
    id integer NOT NULL,
    professor_id integer NOT NULL,
    classroom_id integer NOT NULL,
    type character varying(20) DEFAULT 'recuperacion'::character varying,
    course character varying(100) NOT NULL,
    date date NOT NULL,
    start_time time without time zone NOT NULL,
    end_time time without time zone NOT NULL,
    reason_type character varying(80),
    reason character varying(250),
    schedule_id integer,
    original_date date,
    status character varying(20) DEFAULT 'pendiente'::character varying,
    reply character varying(250),
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP,
    resolved_at timestamp(0) without time zone,
    CONSTRAINT requests_status_check CHECK (((status)::text = ANY ((ARRAY['pendiente'::character varying, 'aprobada'::character varying, 'rechazada'::character varying])::text[]))),
    CONSTRAINT requests_type_check CHECK (((type)::text = ANY ((ARRAY['recuperacion'::character varying, 'emergencia'::character varying])::text[])))
);


--
-- Name: requests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.requests_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: requests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.requests_id_seq OWNED BY public.requests.id;


--
-- Name: schedules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.schedules (
    id integer NOT NULL,
    classroom_id integer NOT NULL,
    professor_id integer NOT NULL,
    course character varying(100) NOT NULL,
    subject_id integer,
    section character varying(20) DEFAULT ''::character varying,
    career_id integer,
    cycle smallint DEFAULT 1,
    academic_period character varying(20) DEFAULT '2026-II'::character varying,
    week_type character varying(10) DEFAULT 'ambas'::character varying,
    dow smallint NOT NULL,
    start_time time without time zone NOT NULL,
    end_time time without time zone NOT NULL,
    CONSTRAINT check_time_order CHECK ((start_time < end_time)),
    CONSTRAINT schedules_dow_check CHECK (((dow >= 1) AND (dow <= 7))),
    CONSTRAINT schedules_week_type_check CHECK (((week_type)::text = ANY ((ARRAY['ambas'::character varying, 'impar'::character varying, 'par'::character varying])::text[])))
);


--
-- Name: schedules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.schedules_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: schedules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.schedules_id_seq OWNED BY public.schedules.id;


--
-- Name: subjects; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.subjects (
    id integer NOT NULL,
    code character varying(20) NOT NULL,
    name character varying(100) NOT NULL,
    career_id integer NOT NULL,
    cycle smallint DEFAULT 1 NOT NULL,
    hours integer DEFAULT 4,
    credits integer DEFAULT 3,
    active smallint DEFAULT 1,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: subjects_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.subjects_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: subjects_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.subjects_id_seq OWNED BY public.subjects.id;


--
-- Name: tutorships; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tutorships (
    id integer NOT NULL,
    professor_id integer NOT NULL,
    career_id integer NOT NULL,
    cycle smallint NOT NULL,
    section character varying(10) DEFAULT 'A'::character varying NOT NULL,
    academic_period character varying(20) DEFAULT '2026-II'::character varying NOT NULL,
    notes character varying(255),
    active smallint DEFAULT 1,
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);


--
-- Name: tutorships_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tutorships_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tutorships_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tutorships_id_seq OWNED BY public.tutorships.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id integer NOT NULL,
    username character varying(40) NOT NULL,
    email character varying(100),
    password character varying(255) NOT NULL,
    role character varying(20) NOT NULL,
    name character varying(100) NOT NULL,
    professor_id integer,
    is_active smallint DEFAULT 1 NOT NULL,
    CONSTRAINT users_role_check CHECK (((role)::text = ANY ((ARRAY['admin'::character varying, 'docente'::character varying])::text[])))
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    AS integer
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
-- Name: access_events id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_events ALTER COLUMN id SET DEFAULT nextval('public.access_events_id_seq'::regclass);


--
-- Name: access_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_logs ALTER COLUMN id SET DEFAULT nextval('public.access_logs_id_seq'::regclass);


--
-- Name: account_activations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.account_activations ALTER COLUMN id SET DEFAULT nextval('public.account_activations_id_seq'::regclass);


--
-- Name: auth_attempts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auth_attempts ALTER COLUMN id SET DEFAULT nextval('public.auth_attempts_id_seq'::regclass);


--
-- Name: careers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.careers ALTER COLUMN id SET DEFAULT nextval('public.careers_id_seq'::regclass);


--
-- Name: classrooms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classrooms ALTER COLUMN id SET DEFAULT nextval('public.classrooms_id_seq'::regclass);


--
-- Name: cycles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cycles ALTER COLUMN id SET DEFAULT nextval('public.cycles_id_seq'::regclass);


--
-- Name: device_cmds id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_cmds ALTER COLUMN id SET DEFAULT nextval('public.device_cmds_id_seq'::regclass);


--
-- Name: device_commands id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_commands ALTER COLUMN id SET DEFAULT nextval('public.device_commands_id_seq'::regclass);


--
-- Name: device_requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_requests ALTER COLUMN id SET DEFAULT nextval('public.device_requests_id_seq'::regclass);


--
-- Name: devices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.devices ALTER COLUMN id SET DEFAULT nextval('public.devices_id_seq'::regclass);


--
-- Name: huellas_docente id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.huellas_docente ALTER COLUMN id SET DEFAULT nextval('public.huellas_docente_id_seq'::regclass);


--
-- Name: password_resets id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_resets ALTER COLUMN id SET DEFAULT nextval('public.password_resets_id_seq'::regclass);


--
-- Name: professor_subjects id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professor_subjects ALTER COLUMN id SET DEFAULT nextval('public.professor_subjects_id_seq'::regclass);


--
-- Name: professors id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professors ALTER COLUMN id SET DEFAULT nextval('public.professors_id_seq'::regclass);


--
-- Name: requests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.requests ALTER COLUMN id SET DEFAULT nextval('public.requests_id_seq'::regclass);


--
-- Name: schedules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules ALTER COLUMN id SET DEFAULT nextval('public.schedules_id_seq'::regclass);


--
-- Name: subjects id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects ALTER COLUMN id SET DEFAULT nextval('public.subjects_id_seq'::regclass);


--
-- Name: tutorships id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tutorships ALTER COLUMN id SET DEFAULT nextval('public.tutorships_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Data for Name: access_events; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.access_events (id, dispositivo_id, aula_id, docente_id, fingerprint_id, event_type, authorized, code, origin, detail, created_at) FROM stdin;
\.


--
-- Data for Name: access_logs; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.access_logs (id, professor_id, professor_name, fingerprint_id, classroom, result, medium, reason, created_at, origin, device_id) FROM stdin;
1	7	Profesor Demo	7	F101	CONCEDIDO	huella	\N	2026-11-20 21:48:21	ESP32 REAL	\N
2	7	Profesor Demo	7	F201	CONCEDIDO	huella	\N	2026-11-20 21:48:21	ESP32 REAL	\N
3	2	Carlos Alberto Mendoza Paredes	2	C1	FUERA DE HORARIO	huella	\N	2026-11-21 20:58:21	ESP32 REAL	\N
4	\N	\N	99	A101	DENEGADO	huella	Huella no reconocida	2026-11-21 21:08:21	ESP32 REAL	\N
5	7	Profesor Demo	\N	F101	CONTINGENCIA	contingencia	Apertura por falla del sensor de huella	2026-11-21 21:23:21	ESP32 REAL	\N
\.


--
-- Data for Name: account_activations; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.account_activations (id, user_id, token_hash, expires_at, used_at, created_at) FROM stdin;
\.


--
-- Data for Name: api_nonces; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.api_nonces (nonce, created_at) FROM stdin;
\.


--
-- Data for Name: auth_attempts; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.auth_attempts (id, scope, subject_hash, created_at) FROM stdin;
\.


--
-- Data for Name: careers; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.careers (id, code, name, area, active, created_at) FROM stdin;
1	DDS	Diseño y Desarrollo de Software	Tecnología Digital	1	2026-11-22 03:58:41
2	RCD	Redes y Comunicaciones de Datos	Tecnología Digital	1	2026-11-22 03:58:41
3	CIB	Ciberseguridad	Tecnología Digital	1	2026-11-22 03:58:41
4	BDC	Big Data y Ciencia de Datos	Tecnología Digital	1	2026-11-22 03:58:41
5	ELC	Electricidad Industrial	Electrotecnia	1	2026-11-22 03:58:41
6	AUT	Electrónica y Automatización Industrial	Electrotecnia	1	2026-11-22 03:58:41
7	MEC	Mecatrónica Industrial	Mecánica	1	2026-11-22 03:58:41
8	MMP	Mantenimiento de Maquinaria de Planta	Mecánica	1	2026-11-22 03:58:41
9	OPM	Operaciones Mineras	Minería y Procesos	1	2026-11-22 03:58:41
10	PQM	Procesos Químicos y Metalúrgicos	Minería y Procesos	1	2026-11-22 03:58:41
11	MMPes	Gestión y Mantenimiento de Maquinaria Pesada	Mecánica	1	2026-11-22 03:58:41
12	GPI	Gestión y Producción Industrial	Gestión	1	2026-11-22 03:58:41
\.


--
-- Data for Name: classrooms; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.classrooms (id, name, pavilion, floor) FROM stdin;
1	A101	A	1
2	A102	A	1
3	A103	A	1
4	A104	A	1
5	A105	A	1
6	A109	A	1
7	A110	A	1
8	A111	A	1
9	A112	A	1
10	A113	A	1
11	A114	A	1
12	A201	A	2
13	A202	A	2
14	A203	A	2
15	A210	A	2
16	A211	A	2
17	A212	A	2
18	A213	A	2
19	A301	A	3
20	A302	A	3
21	A303	A	3
22	A310	A	3
23	A311	A	3
24	A312	A	3
25	A313	A	3
26	A314	A	3
27	A401	A	4
28	A402	A	4
29	A403	A	4
30	A404	A	4
31	A405	A	4
32	A406	A	4
33	A407	A	4
34	A408	A	4
35	A409	A	4
36	A410	A	4
37	A411	A	4
38	A412	A	4
39	A413	A	4
40	A414	A	4
41	B101	B	1
42	B102	B	1
43	B103	B	1
44	B104	B	1
45	B301	B	3
46	B302	B	3
47	B303	B	3
48	B304	B	3
49	C1	C	1
50	C2	C	1
51	C3	C	1
52	C4	C	1
53	C5	C	1
54	C6	C	1
55	E1	E	1
56	E2	E	1
57	E3A	E	1
58	E3B	E	1
59	E4	E	1
60	E5	E	1
61	E6	E	1
62	E7	E	1
63	E8	E	1
64	E9	E	1
65	E10	E	1
66	F101	F	1
67	F102	F	1
68	F103	F	1
69	F104	F	1
70	F105	F	1
71	F106	F	1
72	F201	F	2
73	F202	F	2
74	F203	F	2
75	F204	F	2
76	F205	F	2
77	F301	F	3
78	F302	F	3
79	F303	F	3
80	F304	F	3
81	F305	F	3
82	F306	F	3
83	G1	G	1
84	G2	G	1
85	G3	G	1
86	G4	G	1
87	G5	G	1
88	G6	G	1
89	G7	G	1
90	G8	G	1
91	G9	G	1
92	G10	G	1
93	G11	G	1
94	M1	M	1
95	M2A	M	1
96	M2B	M	1
97	M3	M	1
98	M4	M	1
99	M5	M	1
100	M6	M	1
101	M7	M	1
102	M8	M	1
103	M9	M	1
104	M10	M	1
105	M11	M	1
106	M12	M	1
107	M13	M	1
108	M14	M	1
109	R1	R	1
110	R2	R	1
111	R3	R	1
112	R4	R	1
113	R5	R	1
114	R6	R	1
\.


--
-- Data for Name: cycles; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.cycles (id, name, first_monday, active) FROM stdin;
1	Ciclo 2026-II	2026-11-09	1
\.


--
-- Data for Name: device_cmds; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.device_cmds (id, aula, accion, professor_id, slot, seconds, status, message, created_at) FROM stdin;
\.


--
-- Data for Name: device_commands; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.device_commands (id, dispositivo_id, command_type, fingerprint_id, docente_id, open_ms, status, attempts, result, created_by, created_at, updated_at) FROM stdin;
\.


--
-- Data for Name: device_requests; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.device_requests (id, dispositivo_id, request_id, http_status, response_body, created_at) FROM stdin;
\.


--
-- Data for Name: devices; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.devices (id, device_id, classroom_id, name, ip_address, status, active, last_seen, created_at, secret_ciphertext, firmware, wifi_rssi, tamper_open, templates_count) FROM stdin;
11	ESP32-A001	73	Lector de huella Aula F202	\N	offline	1	\N	2026-11-22 12:45:04	TnASxWsl8Thy0qYTeDCxnBe1ebi2YRfMlH/ZmclOw7RMR04aoYEFyQ/7kZgDu6wKLVKEpjG3sjyqaa4JzPeuDDB1rJCQ1qMRGlEeqiTgrASoUBlzwQjypWLODM4a0MDIo6saK1GyBx8=	\N	\N	\N	\N
\.


--
-- Data for Name: door_state; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.door_state (aula, state, until_at, by_name, updated_at) FROM stdin;
\.


--
-- Data for Name: huellas_docente; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.huellas_docente (id, dispositivo_id, fingerprint_id, docente_id, active, created_at) FROM stdin;
\.


--
-- Data for Name: password_resets; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.password_resets (id, user_id, token_hash, expires_at, used_at, created_at) FROM stdin;
4	1	8160ab7d3447ee4fc9cfe1dad38977510cffb174ceb1c8f20866b7b255f48603	2026-11-21 23:33:31	2026-11-21 22:33:31	2026-11-21 22:33:31
5	1	463a2cd39850b116258392525266b54d347deb625e0b0974adc1342f2383ad9c	2026-11-21 21:33:31	2026-11-21 22:33:31	2026-11-21 22:33:31
6	1	427b9e074ba87fb7a4adcfcb9cc2a2a9418d478f8509617888f704bc18e821db	2026-11-21 23:33:31	2026-11-21 22:33:32	2026-11-21 22:33:31
7	1	59907e6dc8aeac4bf336c6a74880a13a0158950093a4e2b175fd611ec77e4a14	2026-11-21 23:34:24	2026-11-21 22:34:54	2026-11-21 22:34:24
\.


--
-- Data for Name: professor_subjects; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.professor_subjects (id, professor_id, subject_id, cycle, created_at) FROM stdin;
\.


--
-- Data for Name: professors; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.professors (id, code, first_name, last_name, dni, email, career, specialty, active, fingerprint_id) FROM stdin;
1	DOC-0001	María Fernanda	Quispe Rojas	45678123	mquispe@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	1
2	DOC-0002	Carlos Alberto	Mendoza Paredes	40123987	cmendoza@tecsup.edu.pe	Mantenimiento de Maquinaria de Planta	Mantenimiento de Maquinaria de Planta	1	2
3	DOC-0003	Jorge Luis	Huamán Castro	43219876	jhuaman@tecsup.edu.pe	Operaciones Mineras	Operaciones Mineras	1	3
4	DOC-0004	Ana Patricia	Salazar Ríos	46781234	asalazar@tecsup.edu.pe	Gestión y Mantenimiento de Maquinaria Pesada	Gestión y Mantenimiento de Maquinaria Pesada	1	4
5	DOC-0005	Lucía	Vargas Tello	47891234	lvargas@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	5
6	DOC-0006	Diego	Ramírez Peña	44556677	dramirez@tecsup.edu.pe	Redes y Comunicaciones de Datos	Redes y Comunicaciones de Datos	1	6
7	DOC-0007	Profesor	Demo	60600930	demo@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	7
8	DOC-0008	Guillermo	Benavides Linares	29481920	gbenavides@tecsup.edu.pe	Electricidad Industrial	Electricidad Industrial	1	8
9	DOC-0009	Patricia Elena	Cáceres Flores	41209384	pcaceres@tecsup.edu.pe	Electrónica y Automatización Industrial	Electrónica y Automatización Industrial	1	9
10	DOC-0010	Raúl Fernando	Zeballos Medina	30491823	rzeballos@tecsup.edu.pe	Mecatrónica Industrial	Mecatrónica Industrial	1	10
11	DOC-0011	Silvia Beatriz	Alarcón Valdivia	42910293	salarcon@tecsup.edu.pe	Big Data y Ciencia de Datos	Big Data y Ciencia de Datos	1	11
12	DOC-0012	Héctor Manuel	Chávez Portugal	43819201	hchavez@tecsup.edu.pe	Procesos Químicos y Metalúrgicos	Procesos Químicos y Metalúrgicos	1	12
13	DOC-0013	Carmen Rosa	Montoya Delgado	29581923	cmontoya@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	13
14	DOC-0014	Víctor Andrés	Villanueva Tejada	44918273	vvillanueva@tecsup.edu.pe	Ciberseguridad	Ciberseguridad	1	14
15	DOC-0015	Diana Carolina	Ponce de León	46192834	dponce@tecsup.edu.pe	Gestión y Producción Industrial	Gestión y Producción Industrial	1	15
16	DOC-0016	Enrique Javier	Cornejo Barreda	30591827	ecornejo@tecsup.edu.pe	Mecánica Automotriz	Mecánica Automotriz	1	16
17	DOC-0017	Miriam Janet	Condori Mamani	45819204	mcondori@tecsup.edu.pe	Big Data y Ciencia de Datos	Big Data y Ciencia de Datos	1	17
18	DOC-0018	Renzo Daniel	Aragón Morales	43910284	raragon@tecsup.edu.pe	Redes y Comunicaciones de Datos	Redes y Comunicaciones de Datos	1	18
19	DOC-0019	Claudia Vanessa	Bustamante Cano	44829103	cbustamante@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	19
20	DOC-0020	Marcos Antonio	Valdivia Galdos	29482910	mvaldivia@tecsup.edu.pe	Electricidad Industrial	Electricidad Industrial	1	20
21	DOC-0021	Jhordan	Sullca Sullca	03495434	sullcajhordaning@gmail.com	Administración y Gestión de TI	Administración y Gestión de TI	1	\N
22	DOC-0022	Rocío del Pilar	Apaza Gutiérrez	45910293	rapaza@tecsup.edu.pe	Electrónica y Automatización Industrial	Electrónica y Automatización Industrial	1	\N
23	DOC-0023	Gustavo Adolfo	Paredes Núñez	30918273	gparedes@tecsup.edu.pe	Mecatrónica Industrial	Mecatrónica Industrial	1	\N
24	DOC-0024	Karen Lisbeth	Flores Quispe	46928103	kflores@tecsup.edu.pe	Gestión de Seguridad y Salud en el Trabajo	Gestión de Seguridad y Salud en el Trabajo	1	\N
25	DOC-0025	César Augusto	Ticona Herrera	43829102	cticona@tecsup.edu.pe	Operaciones Mineras	Operaciones Mineras	1	\N
26	DOC-0026	Rosa Angélica	Lazo Vizcarra	29481928	rlazo@tecsup.edu.pe	Procesos Químicos y Metalúrgicos	Procesos Químicos y Metalúrgicos	1	\N
27	DOC-0027	Julio César	Maldonado Coaguila	41928374	jmaldonado@tecsup.edu.pe	Mantenimiento de Maquinaria Pesada	Mantenimiento de Maquinaria Pesada	1	\N
28	DOC-0028	Beatriz Elena	Rivera Fuentes	45829102	brivera@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	\N
29	DOC-0029	Pedro Pablo	Guillén Begazo	30492819	pguillen@tecsup.edu.pe	Mecánica de Producción	Mecánica de Producción	1	\N
30	DOC-0030	Karla Milagros	Sánchez Ramos	44819203	ksanchez@tecsup.edu.pe	Big Data y Ciencia de Datos	Big Data y Ciencia de Datos	1	\N
31	DOC-0031	Jhordan Marius Sullca Avalos	Avalos	60662341	jhordan.sullca@tecsup.edu.pe	Diseño y Desarrollo de Software	Diseño y Desarrollo de Software	1	\N
\.


--
-- Data for Name: requests; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.requests (id, professor_id, classroom_id, type, course, date, start_time, end_time, reason_type, reason, schedule_id, original_date, status, reply, created_at, resolved_at) FROM stdin;
1	5	66	recuperacion	Desarrollo Web Frontend	2026-11-22	08:00:00	09:40:00	Paro o huelga	Clase cancelada por paro docente el lunes	\N	\N	aprobada	Aula habilitada.	2026-11-21 21:48:21	2026-11-21 22:03:46
2	6	41	emergencia	Redes de Computadoras I	2026-11-21	15:30:00	17:10:00	Emergencia familiar	Se quedó la puerta cerrada con los equipos dentro	\N	\N	aprobada	Aula habilitada.	2026-11-21 21:48:21	2026-11-21 22:03:45
3	7	1	recuperacion	Arquitectura de Software	2026-11-22	08:00:00	09:40:00	Otros	Recuperación de sesión técnica de laboratorio	\N	\N	aprobada	Aula habilitada.	2026-11-21 21:48:21	2026-11-21 22:03:44
4	4	41	recuperacion	Sistemas Hidráulicos	2026-11-22	09:40:00	11:20:00	Problemas de salud	Licencia médica el martes	\N	\N	aprobada	Aula habilitada.	2026-11-21 21:48:21	2026-11-21 21:48:21
\.


--
-- Data for Name: schedules; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.schedules (id, classroom_id, professor_id, course, subject_id, section, career_id, cycle, academic_period, week_type, dow, start_time, end_time) FROM stdin;
1	6	1	Desarrollo Web Frontend	5	6C11(C)	1	3	2026-II	ambas	1	08:50:00	12:10:00
2	6	1	Desarrollo Web Frontend	5	5C11(B)	1	3	2026-II	ambas	2	11:20:00	13:00:00
3	6	1	Desarrollo Web Frontend	5	5C19(A)	1	3	2026-II	ambas	3	08:50:00	12:10:00
4	6	1	Desarrollo Web Frontend	5	3C18(B)	1	3	2026-II	ambas	4	08:50:00	12:10:00
5	105	2	Gestión del Mantenimiento Preventivo	30	2C20(A)	8	1	2026-II	ambas	1	11:20:00	13:00:00
6	105	2	Gestión del Mantenimiento Preventivo	30	6C15(A)	8	1	2026-II	ambas	2	08:50:00	12:10:00
7	105	2	Gestión del Mantenimiento Preventivo	30	4C22(A)	8	1	2026-II	ambas	3	10:30:00	12:10:00
8	105	2	Gestión del Mantenimiento Preventivo	30	3C18(B)	8	1	2026-II	ambas	5	08:50:00	12:10:00
9	114	3	Perforación y Voladura Aplicada	31	6C11(C)	9	2	2026-II	ambas	1	14:40:00	17:10:00
10	114	3	Perforación y Voladura Aplicada	31	5C11(B)	9	2	2026-II	ambas	2	13:50:00	15:30:00
11	114	3	Perforación y Voladura Aplicada	31	4C22(A)	9	2	2026-II	ambas	4	13:50:00	17:10:00
12	114	3	Perforación y Voladura Aplicada	31	5C11(B)	9	2	2026-II	ambas	5	14:40:00	17:10:00
13	50	4	Sistemas Hidráulicos de Maquinaria Pesada	5	3C18(B)	1	3	2026-II	ambas	1	08:50:00	12:10:00
14	50	4	Sistemas Hidráulicos de Maquinaria Pesada	5	5C19(A)	1	3	2026-II	ambas	3	09:40:00	11:20:00
15	50	4	Sistemas Hidráulicos de Maquinaria Pesada	5	5C11(A)	1	3	2026-II	ambas	4	07:10:00	09:40:00
16	50	4	Sistemas Hidráulicos de Maquinaria Pesada	5	5C11(A)	1	3	2026-II	ambas	5	11:20:00	13:00:00
17	50	4	Diagnóstico Electrónico de Motores Diésel	5	5C19(A)	1	3	2026-II	ambas	5	08:00:00	09:40:00
18	75	5	Desarrollo Web Frontend	5	6C11(C)	1	3	2026-II	ambas	1	08:50:00	12:10:00
19	75	5	Desarrollo Web Frontend	5	4C22(A)	1	3	2026-II	ambas	2	07:10:00	09:40:00
20	75	5	Desarrollo Web Frontend	5	6C11(C)	1	3	2026-II	ambas	3	08:50:00	12:10:00
21	75	5	Desarrollo Web Frontend	5	2C20(A)	1	3	2026-II	ambas	5	10:30:00	12:10:00
22	72	6	Redes de Computadoras I	14	6C11(C)	2	2	2026-II	ambas	2	07:10:00	09:40:00
23	72	6	Enrutamiento y Conmutación	15	6C15(A)	2	3	2026-II	ambas	2	09:40:00	11:20:00
24	72	6	Redes de Computadoras I	14	5C11(A)	2	2	2026-II	ambas	3	10:30:00	12:10:00
25	72	6	Redes de Computadoras I	14	6C15(A)	2	2	2026-II	ambas	4	07:10:00	09:40:00
26	72	6	Redes de Computadoras I	14	5C11(A)	2	2	2026-II	ambas	5	08:00:00	09:40:00
27	73	7	Desarrollo Web Frontend	5	6C11(C)	1	3	2026-II	ambas	1	08:50:00	12:10:00
28	73	7	Desarrollo Web Frontend	5	5C11(B)	1	3	2026-II	ambas	3	08:50:00	12:10:00
29	73	7	Desarrollo Web Frontend	5	5C19(A)	1	3	2026-II	ambas	4	11:20:00	13:00:00
30	73	7	Desarrollo Web Frontend	5	6C15(A)	1	3	2026-II	ambas	5	09:40:00	11:20:00
31	44	8	Circuitos Eléctricos Industriales	24	6C15(A)	5	1	2026-II	ambas	1	11:20:00	13:00:00
32	44	8	Instalaciones Eléctricas de Media Tensión	5	6C11(C)	1	3	2026-II	ambas	1	08:00:00	09:40:00
33	44	8	Circuitos Eléctricos Industriales	24	5C11(A)	5	1	2026-II	ambas	2	08:00:00	09:40:00
34	44	8	Circuitos Eléctricos Industriales	24	4C22(A)	5	1	2026-II	ambas	4	09:40:00	11:20:00
35	44	8	Circuitos Eléctricos Industriales	24	6C11(C)	5	1	2026-II	ambas	5	11:20:00	13:00:00
36	44	8	Instalaciones Eléctricas de Media Tensión	5	2C20(A)	1	3	2026-II	ambas	5	09:40:00	11:20:00
37	55	9	Controladores Lógicos Programables (PLC)	26	2C20(A)	6	3	2026-II	ambas	1	10:30:00	12:10:00
38	55	9	Sistemas SCADA y Redes Industriales	27	6C11(C)	6	4	2026-II	ambas	1	07:10:00	09:40:00
39	55	9	Controladores Lógicos Programables (PLC)	26	3C18(B)	6	3	2026-II	ambas	2	09:40:00	11:20:00
40	55	9	Controladores Lógicos Programables (PLC)	26	5C11(A)	6	3	2026-II	ambas	3	08:00:00	09:40:00
41	55	9	Controladores Lógicos Programables (PLC)	26	5C11(A)	6	3	2026-II	ambas	4	08:00:00	09:40:00
42	55	9	Sistemas SCADA y Redes Industriales	27	4C22(A)	6	4	2026-II	ambas	4	11:20:00	13:00:00
43	41	10	Robótica Industrial	28	5C11(B)	7	5	2026-II	ambas	1	16:20:00	18:00:00
44	41	10	Robótica Industrial	28	5C11(A)	7	5	2026-II	ambas	2	14:40:00	17:10:00
45	41	10	Robótica Industrial	28	5C19(A)	7	5	2026-II	ambas	3	16:20:00	18:00:00
46	41	10	Robótica Industrial	28	5C19(A)	7	5	2026-II	ambas	5	14:40:00	16:20:00
47	41	10	Sistemas Electroneumáticos y Oleohidráulicos	29	4C22(A)	7	6	2026-II	ambas	5	16:20:00	18:00:00
48	80	11	Machine Learning Aplicado	5	6C15(A)	1	3	2026-II	ambas	1	08:00:00	09:40:00
49	75	11	Machine Learning Aplicado	5	5C19(A)	1	3	2026-II	ambas	2	09:40:00	11:20:00
50	80	11	Procesamiento de Big Data	5	6C15(A)	1	3	2026-II	ambas	2	08:00:00	09:40:00
51	80	11	Machine Learning Aplicado	5	4C22(A)	1	3	2026-II	ambas	3	10:30:00	12:10:00
52	80	11	Procesamiento de Big Data	5	3C18(B)	1	3	2026-II	ambas	3	07:10:00	09:40:00
53	75	11	Machine Learning Aplicado	5	3C18(B)	1	3	2026-II	ambas	4	08:50:00	12:10:00
54	93	12	Metalurgia Extractiva y Flotación	32	3C18(B)	10	3	2026-II	ambas	1	10:30:00	12:10:00
55	93	12	Metalurgia Extractiva y Flotación	32	5C19(A)	10	3	2026-II	ambas	2	08:50:00	12:10:00
56	93	12	Metalurgia Extractiva y Flotación	32	3C18(B)	10	3	2026-II	ambas	3	08:50:00	12:10:00
57	93	12	Metalurgia Extractiva y Flotación	32	5C11(A)	10	3	2026-II	ambas	4	10:30:00	12:10:00
58	93	12	Balance de Materia y Energía	5	2C20(A)	1	3	2026-II	ambas	4	08:00:00	09:40:00
59	18	13	Desarrollo Web Frontend	5	6C11(C)	1	3	2026-II	ambas	1	08:50:00	12:10:00
60	18	13	Desarrollo Web Frontend	5	5C11(A)	1	3	2026-II	ambas	2	07:10:00	09:40:00
61	18	13	Backend con APIs RESTful	7	5C11(A)	1	4	2026-II	ambas	2	09:40:00	11:20:00
62	18	13	Desarrollo Web Frontend	5	4C22(A)	1	3	2026-II	ambas	3	07:10:00	09:40:00
63	18	13	Backend con APIs RESTful	7	4C22(A)	1	4	2026-II	ambas	3	11:20:00	13:00:00
64	18	13	Desarrollo Web Frontend	5	5C19(A)	1	3	2026-II	ambas	5	10:30:00	12:10:00
65	3	14	Fundamentos de Ciberseguridad	19	2C20(A)	3	1	2026-II	ambas	1	07:10:00	09:40:00
66	3	14	Hacking Ético y Auditoría	21	6C15(A)	3	3	2026-II	ambas	1	09:40:00	11:20:00
67	3	14	Fundamentos de Ciberseguridad	19	2C20(A)	3	1	2026-II	ambas	2	09:40:00	11:20:00
68	3	14	Fundamentos de Ciberseguridad	19	5C19(A)	3	1	2026-II	ambas	3	09:40:00	11:20:00
69	3	14	Fundamentos de Ciberseguridad	19	6C15(A)	3	1	2026-II	ambas	5	08:50:00	12:10:00
70	111	15	Optimización de la Cadena de Suministro	5	5C11(B)	1	3	2026-II	ambas	2	08:00:00	09:40:00
71	111	15	Lean Manufacturing y Mejora Continua	5	4C22(A)	1	3	2026-II	ambas	2	10:30:00	12:10:00
72	111	15	Optimización de la Cadena de Suministro	5	5C11(B)	1	3	2026-II	ambas	3	08:00:00	09:40:00
73	111	15	Lean Manufacturing y Mejora Continua	5	5C19(A)	1	3	2026-II	ambas	3	11:20:00	13:00:00
74	111	15	Optimización de la Cadena de Suministro	5	5C11(B)	1	3	2026-II	ambas	4	11:20:00	13:00:00
75	111	15	Lean Manufacturing y Mejora Continua	5	6C15(A)	1	3	2026-II	ambas	4	07:10:00	09:40:00
76	111	15	Optimización de la Cadena de Suministro	5	2C20(A)	1	3	2026-II	ambas	5	08:00:00	09:40:00
77	111	15	Lean Manufacturing y Mejora Continua	5	5C19(A)	1	3	2026-II	ambas	5	09:40:00	11:20:00
78	100	16	Inyección Electrónica Diésel y Gasolina	5	3C18(B)	1	3	2026-II	ambas	1	07:10:00	09:40:00
79	100	16	Sistemas de Frenos ABS y Estabilidad	5	5C19(A)	1	3	2026-II	ambas	1	11:20:00	13:00:00
80	100	16	Inyección Electrónica Diésel y Gasolina	5	3C18(B)	1	3	2026-II	ambas	3	08:50:00	12:10:00
81	100	16	Inyección Electrónica Diésel y Gasolina	5	6C11(C)	1	3	2026-II	ambas	4	11:20:00	13:00:00
82	100	16	Sistemas de Frenos ABS y Estabilidad	5	6C11(C)	1	3	2026-II	ambas	4	09:40:00	11:20:00
83	100	16	Inyección Electrónica Diésel y Gasolina	5	5C11(B)	1	3	2026-II	ambas	5	08:50:00	12:10:00
84	19	17	Machine Learning Aplicado	5	6C15(A)	1	3	2026-II	ambas	1	09:40:00	11:20:00
85	19	17	Procesamiento de Big Data	5	5C11(A)	1	3	2026-II	ambas	1	08:00:00	09:40:00
86	19	17	Machine Learning Aplicado	5	5C11(B)	1	3	2026-II	ambas	3	11:20:00	13:00:00
87	19	17	Machine Learning Aplicado	5	6C15(A)	1	3	2026-II	ambas	4	11:20:00	13:00:00
88	19	17	Procesamiento de Big Data	5	4C22(A)	1	3	2026-II	ambas	4	09:40:00	11:20:00
89	19	17	Machine Learning Aplicado	5	2C20(A)	1	3	2026-II	ambas	5	08:00:00	09:40:00
90	73	18	Redes de Computadoras I	14	4C22(A)	2	2	2026-II	ambas	1	16:20:00	18:00:00
91	73	18	Redes de Computadoras I	14	5C19(A)	2	2	2026-II	ambas	3	13:50:00	17:10:00
92	73	18	Redes de Computadoras I	14	5C11(B)	2	2	2026-II	ambas	4	16:20:00	18:00:00
93	73	18	Enrutamiento y Conmutación	15	3C18(B)	2	3	2026-II	ambas	4	14:40:00	16:20:00
94	73	18	Redes de Computadoras I	14	5C11(B)	2	2	2026-II	ambas	5	15:30:00	17:10:00
95	73	18	Enrutamiento y Conmutación	15	2C20(A)	2	3	2026-II	ambas	5	13:50:00	15:30:00
96	79	19	Desarrollo Web Frontend	5	2C20(A)	1	3	2026-II	ambas	1	11:20:00	13:00:00
97	79	19	Desarrollo Web Frontend	5	2C20(A)	1	3	2026-II	ambas	2	07:10:00	09:40:00
98	79	19	Desarrollo Web Frontend	5	5C19(A)	1	3	2026-II	ambas	4	08:00:00	09:40:00
99	79	19	Backend con APIs RESTful	7	2C20(A)	1	4	2026-II	ambas	4	10:30:00	12:10:00
100	79	19	Desarrollo Web Frontend	5	6C15(A)	1	3	2026-II	ambas	5	07:10:00	09:40:00
101	79	19	Backend con APIs RESTful	7	6C15(A)	1	4	2026-II	ambas	5	11:20:00	13:00:00
102	59	20	Circuitos Eléctricos Industriales	24	4C22(A)	5	1	2026-II	ambas	1	13:50:00	17:10:00
103	59	20	Circuitos Eléctricos Industriales	24	6C11(C)	5	1	2026-II	ambas	2	14:40:00	16:20:00
104	59	20	Instalaciones Eléctricas de Media Tensión	5	3C18(B)	1	3	2026-II	ambas	2	16:20:00	18:00:00
105	59	20	Circuitos Eléctricos Industriales	24	5C11(B)	5	1	2026-II	ambas	3	15:30:00	17:10:00
106	59	20	Instalaciones Eléctricas de Media Tensión	5	5C11(A)	1	3	2026-II	ambas	3	13:50:00	15:30:00
107	59	20	Circuitos Eléctricos Industriales	24	5C11(B)	5	1	2026-II	ambas	4	14:40:00	16:20:00
108	59	20	Instalaciones Eléctricas de Media Tensión	5	5C11(B)	1	3	2026-II	ambas	4	16:20:00	18:00:00
109	72	21	Gestión de Proyectos con Scrum/Agile	5	5C11(B)	1	3	2026-II	ambas	3	18:00:00	20:30:00
110	72	21	Gestión de Proyectos con Scrum/Agile	5	3C18(B)	1	3	2026-II	ambas	5	18:00:00	20:30:00
111	42	22	Controladores Lógicos Programables (PLC)	26	2C20(A)	6	3	2026-II	ambas	1	14:40:00	17:10:00
112	42	22	Controladores Lógicos Programables (PLC)	26	6C15(A)	6	3	2026-II	ambas	3	16:20:00	18:00:00
113	45	23	Robótica Industrial	28	3C18(B)	7	5	2026-II	ambas	1	13:50:00	17:10:00
114	42	23	Robótica Industrial	28	5C11(B)	7	5	2026-II	ambas	2	13:50:00	17:10:00
115	113	24	Normativa OSHA y Ley 29783	5	5C11(B)	1	3	2026-II	ambas	3	19:40:00	21:20:00
116	113	24	Normativa OSHA y Ley 29783	5	5C19(A)	1	3	2026-II	ambas	4	18:00:00	21:20:00
117	83	25	Perforación y Voladura Aplicada	31	5C19(A)	9	2	2026-II	ambas	1	20:30:00	22:10:00
118	83	25	Perforación y Voladura Aplicada	31	4C22(A)	9	2	2026-II	ambas	4	20:30:00	22:10:00
119	112	26	Metalurgia Extractiva y Flotación	32	6C11(C)	10	3	2026-II	ambas	3	18:00:00	21:20:00
120	112	26	Metalurgia Extractiva y Flotación	32	2C20(A)	10	3	2026-II	ambas	5	20:30:00	22:10:00
121	107	27	Tecnología Aplicada	5	6C15(A)	1	3	2026-II	ambas	3	15:30:00	17:10:00
122	107	27	Tecnología Aplicada	5	3C18(B)	1	3	2026-II	ambas	5	13:50:00	15:30:00
123	29	28	Desarrollo Web Frontend	5	5C11(A)	1	3	2026-II	ambas	4	15:30:00	17:10:00
124	29	28	Desarrollo Web Frontend	5	5C19(A)	1	3	2026-II	ambas	5	16:20:00	18:00:00
125	50	29	Mecanizado por Control Numérico (CNC)	5	5C19(A)	1	3	2026-II	ambas	2	19:40:00	21:20:00
126	50	29	Mecanizado por Control Numérico (CNC)	5	3C18(B)	1	3	2026-II	ambas	3	19:40:00	21:20:00
127	36	30	Machine Learning Aplicado	5	6C15(A)	1	3	2026-II	ambas	2	13:50:00	15:30:00
128	36	30	Machine Learning Aplicado	5	2C20(A)	1	3	2026-II	ambas	5	13:50:00	17:10:00
\.


--
-- Data for Name: subjects; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.subjects (id, code, name, career_id, cycle, hours, credits, active, created_at) FROM stdin;
1	DDS-101	Fundamentos de Programación	1	1	5	4	1	2026-11-22 03:58:41
2	DDS-102	Modelado de Bases de Datos	1	1	4	3	1	2026-11-22 03:58:41
3	DDS-201	Programación Orientada a Objetos	1	2	5	4	1	2026-11-22 03:58:41
4	DDS-202	Bases de Datos Relacionales y NoSQL	1	2	4	3	1	2026-11-22 03:58:41
5	DDS-301	Desarrollo Web Frontend	1	3	5	4	1	2026-11-22 03:58:41
6	DDS-302	Estructuras de Datos y Algoritmos	1	3	4	3	1	2026-11-22 03:58:41
7	DDS-401	Backend con APIs RESTful	1	4	5	4	1	2026-11-22 03:58:41
8	DDS-402	Arquitectura de Software	1	4	4	3	1	2026-11-22 03:58:41
9	DDS-501	Desarrollo de Aplicaciones Móviles	1	5	5	4	1	2026-11-22 03:58:41
10	DDS-502	Pruebas de Software y QA	1	5	4	3	1	2026-11-22 03:58:41
11	DDS-601	DevOps e Integración Continua	1	6	5	4	1	2026-11-22 03:58:41
12	DDS-602	Proyecto de Innovación en Software	1	6	6	5	1	2026-11-22 03:58:41
13	RCD-101	Introducción a las Telecomunicaciones	2	1	4	3	1	2026-11-22 03:58:41
14	RCD-201	Redes de Computadoras I	2	2	5	4	1	2026-11-22 03:58:41
15	RCD-301	Enrutamiento y Conmutación	2	3	5	4	1	2026-11-22 03:58:41
16	RCD-401	Seguridad en Redes	2	4	4	3	1	2026-11-22 03:58:41
17	RCD-501	Servicios Telemáticos e Internet	2	5	5	4	1	2026-11-22 03:58:41
18	RCD-601	Infraestructura Cloud y Virtualización	2	6	5	4	1	2026-11-22 03:58:41
19	CIB-101	Fundamentos de Ciberseguridad	3	1	4	3	1	2026-11-22 03:58:41
20	CIB-201	Sistemas Operativos Seguros	3	2	5	4	1	2026-11-22 03:58:41
21	CIB-301	Hacking Ético y Auditoría	3	3	5	4	1	2026-11-22 03:58:41
22	CIB-401	Seguridad Ofensiva y Pentesting	3	4	5	4	1	2026-11-22 03:58:41
23	CIB-501	Gestión de Incidentes y Forense	3	5	4	3	1	2026-11-22 03:58:41
24	AUT-101	Circuitos Eléctricos Industriales	5	1	5	4	1	2026-11-22 03:58:41
25	AUT-201	Electrónica Digital y Microcontroladores	6	2	5	4	1	2026-11-22 03:58:41
26	AUT-301	Controladores Lógicos Programables (PLC)	6	3	5	4	1	2026-11-22 03:58:41
27	AUT-401	Sistemas SCADA y Redes Industriales	6	4	5	4	1	2026-11-22 03:58:41
28	MEC-501	Robótica Industrial	7	5	5	4	1	2026-11-22 03:58:41
29	MEC-601	Sistemas Electroneumáticos y Oleohidráulicos	7	6	5	4	1	2026-11-22 03:58:41
30	MMP-101	Gestión del Mantenimiento Preventivo	8	1	4	3	1	2026-11-22 03:58:41
31	OPM-201	Perforación y Voladura Aplicada	9	2	5	4	1	2026-11-22 03:58:41
32	PQM-301	Metalurgia Extractiva y Flotación	10	3	5	4	1	2026-11-22 03:58:41
33	MMP-401	Análisis de Vibraciones y Termografía	8	4	4	3	1	2026-11-22 03:58:41
\.


--
-- Data for Name: tutorships; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.tutorships (id, professor_id, career_id, cycle, section, academic_period, notes, active, created_at) FROM stdin;
1	1	1	1	A	2026-II	Acompañamiento a ingresantes de primer ciclo	1	2026-11-22 03:58:41
2	5	1	3	A	2026-II	Seguimiento de desarrollo de proyectos	1	2026-11-22 03:58:41
3	7	1	5	A	2026-II	Tutoría de empleabilidad y prácticas pre-profesionales	1	2026-11-22 03:58:41
4	6	2	2	A	2026-II	Seguimiento académico de redes	1	2026-11-22 03:58:41
5	8	5	4	A	2026-II	Tutoría técnica de proyectos eléctricos	1	2026-11-22 03:58:41
\.


--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

COPY public.users (id, username, email, password, role, name, professor_id, is_active) FROM stdin;
1	admin	admin@tecsup.edu.pe	$2y$10$ko3yPjba6RplySr179BSQOI7jlioHZIQw/P2atMLNrnaYSWeI6GlG	admin	Administrador	\N	1
2	profesor	demo@tecsup.edu.pe	$2y$10$kWmFL/a3w6KkXL5AQK139eLw.qeSGY.Hdt9SjiPTdrIABmTTCQURm	docente	Profesor Demo	7	1
\.


--
-- Name: access_events_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.access_events_id_seq', 9, false);


--
-- Name: access_logs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.access_logs_id_seq', 13, false);


--
-- Name: account_activations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.account_activations_id_seq', 1, false);


--
-- Name: auth_attempts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.auth_attempts_id_seq', 1, false);


--
-- Name: careers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.careers_id_seq', 13, false);


--
-- Name: classrooms_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.classrooms_id_seq', 115, false);


--
-- Name: cycles_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cycles_id_seq', 2, false);


--
-- Name: device_cmds_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.device_cmds_id_seq', 1, false);


--
-- Name: device_commands_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.device_commands_id_seq', 3, false);


--
-- Name: device_requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.device_requests_id_seq', 13, false);


--
-- Name: devices_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.devices_id_seq', 11, true);


--
-- Name: huellas_docente_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.huellas_docente_id_seq', 3, false);


--
-- Name: password_resets_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.password_resets_id_seq', 8, false);


--
-- Name: professor_subjects_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.professor_subjects_id_seq', 1, false);


--
-- Name: professors_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.professors_id_seq', 32, false);


--
-- Name: requests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.requests_id_seq', 5, false);


--
-- Name: schedules_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.schedules_id_seq', 129, false);


--
-- Name: subjects_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.subjects_id_seq', 34, false);


--
-- Name: tutorships_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.tutorships_id_seq', 6, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 3, false);


--
-- Name: access_events access_events_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_events
    ADD CONSTRAINT access_events_pkey PRIMARY KEY (id);


--
-- Name: access_logs access_logs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_logs
    ADD CONSTRAINT access_logs_pkey PRIMARY KEY (id);


--
-- Name: account_activations account_activations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.account_activations
    ADD CONSTRAINT account_activations_pkey PRIMARY KEY (id);


--
-- Name: account_activations account_activations_token_hash_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.account_activations
    ADD CONSTRAINT account_activations_token_hash_key UNIQUE (token_hash);


--
-- Name: api_nonces api_nonces_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.api_nonces
    ADD CONSTRAINT api_nonces_pkey PRIMARY KEY (nonce);


--
-- Name: auth_attempts auth_attempts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.auth_attempts
    ADD CONSTRAINT auth_attempts_pkey PRIMARY KEY (id);


--
-- Name: careers careers_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.careers
    ADD CONSTRAINT careers_code_key UNIQUE (code);


--
-- Name: careers careers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.careers
    ADD CONSTRAINT careers_pkey PRIMARY KEY (id);


--
-- Name: classrooms classrooms_name_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classrooms
    ADD CONSTRAINT classrooms_name_key UNIQUE (name);


--
-- Name: classrooms classrooms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classrooms
    ADD CONSTRAINT classrooms_pkey PRIMARY KEY (id);


--
-- Name: cycles cycles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cycles
    ADD CONSTRAINT cycles_pkey PRIMARY KEY (id);


--
-- Name: device_cmds device_cmds_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_cmds
    ADD CONSTRAINT device_cmds_pkey PRIMARY KEY (id);


--
-- Name: device_commands device_commands_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_commands
    ADD CONSTRAINT device_commands_pkey PRIMARY KEY (id);


--
-- Name: device_requests device_requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_requests
    ADD CONSTRAINT device_requests_pkey PRIMARY KEY (id);


--
-- Name: devices devices_device_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.devices
    ADD CONSTRAINT devices_device_id_key UNIQUE (device_id);


--
-- Name: devices devices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.devices
    ADD CONSTRAINT devices_pkey PRIMARY KEY (id);


--
-- Name: door_state door_state_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.door_state
    ADD CONSTRAINT door_state_pkey PRIMARY KEY (aula);


--
-- Name: huellas_docente huellas_docente_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.huellas_docente
    ADD CONSTRAINT huellas_docente_pkey PRIMARY KEY (id);


--
-- Name: password_resets password_resets_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_resets
    ADD CONSTRAINT password_resets_pkey PRIMARY KEY (id);


--
-- Name: professor_subjects professor_subjects_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professor_subjects
    ADD CONSTRAINT professor_subjects_pkey PRIMARY KEY (id);


--
-- Name: professors professors_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professors
    ADD CONSTRAINT professors_code_key UNIQUE (code);


--
-- Name: professors professors_dni_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professors
    ADD CONSTRAINT professors_dni_key UNIQUE (dni);


--
-- Name: professors professors_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professors
    ADD CONSTRAINT professors_email_key UNIQUE (email);


--
-- Name: professors professors_fingerprint_id_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professors
    ADD CONSTRAINT professors_fingerprint_id_key UNIQUE (fingerprint_id);


--
-- Name: professors professors_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professors
    ADD CONSTRAINT professors_pkey PRIMARY KEY (id);


--
-- Name: requests requests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.requests
    ADD CONSTRAINT requests_pkey PRIMARY KEY (id);


--
-- Name: schedules schedules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_pkey PRIMARY KEY (id);


--
-- Name: subjects subjects_code_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects
    ADD CONSTRAINT subjects_code_key UNIQUE (code);


--
-- Name: subjects subjects_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects
    ADD CONSTRAINT subjects_pkey PRIMARY KEY (id);


--
-- Name: tutorships tutorships_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tutorships
    ADD CONSTRAINT tutorships_pkey PRIMARY KEY (id);


--
-- Name: huellas_docente uq_device_fingerprint; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.huellas_docente
    ADD CONSTRAINT uq_device_fingerprint UNIQUE (dispositivo_id, fingerprint_id);


--
-- Name: device_requests uq_device_request; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_requests
    ADD CONSTRAINT uq_device_request UNIQUE (dispositivo_id, request_id);


--
-- Name: professor_subjects uq_prof_subject_cycle; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professor_subjects
    ADD CONSTRAINT uq_prof_subject_cycle UNIQUE (professor_id, subject_id, cycle);


--
-- Name: tutorships uq_tutor_group; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tutorships
    ADD CONSTRAINT uq_tutor_group UNIQUE (career_id, cycle, section, academic_period);


--
-- Name: users users_email_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_key UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: users users_username_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_username_key UNIQUE (username);


--
-- Name: idx_access_events_classroom; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_access_events_classroom ON public.access_events USING btree (aula_id, created_at);


--
-- Name: idx_access_events_created; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_access_events_created ON public.access_events USING btree (created_at);


--
-- Name: idx_access_events_device; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_access_events_device ON public.access_events USING btree (dispositivo_id, created_at);


--
-- Name: idx_access_events_teacher; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_access_events_teacher ON public.access_events USING btree (docente_id, created_at);


--
-- Name: idx_access_logs_created; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_access_logs_created ON public.access_logs USING btree (created_at);


--
-- Name: idx_access_logs_prof; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_access_logs_prof ON public.access_logs USING btree (professor_id);


--
-- Name: idx_activation_user; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_activation_user ON public.account_activations USING btree (user_id, used_at);


--
-- Name: idx_auth_attempts_window; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_auth_attempts_window ON public.auth_attempts USING btree (scope, subject_hash, created_at);


--
-- Name: idx_device_command_queue; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_device_command_queue ON public.device_commands USING btree (dispositivo_id, status, id);


--
-- Name: idx_device_command_timeout; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_device_command_timeout ON public.device_commands USING btree (status, updated_at);


--
-- Name: idx_device_requests_created; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_device_requests_created ON public.device_requests USING btree (created_at);


--
-- Name: idx_fp_teacher; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_fp_teacher ON public.huellas_docente USING btree (docente_id);


--
-- Name: idx_pwd_resets_token; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pwd_resets_token ON public.password_resets USING btree (token_hash);


--
-- Name: idx_pwd_resets_user; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_pwd_resets_user ON public.password_resets USING btree (user_id);


--
-- Name: idx_schedules_prof; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_schedules_prof ON public.schedules USING btree (professor_id);


--
-- Name: idx_schedules_room; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_schedules_room ON public.schedules USING btree (classroom_id);


--
-- Name: access_events access_events_aula_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_events
    ADD CONSTRAINT access_events_aula_id_fkey FOREIGN KEY (aula_id) REFERENCES public.classrooms(id) ON DELETE SET NULL;


--
-- Name: access_events access_events_dispositivo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_events
    ADD CONSTRAINT access_events_dispositivo_id_fkey FOREIGN KEY (dispositivo_id) REFERENCES public.devices(id) ON DELETE SET NULL;


--
-- Name: access_events access_events_docente_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.access_events
    ADD CONSTRAINT access_events_docente_id_fkey FOREIGN KEY (docente_id) REFERENCES public.professors(id) ON DELETE SET NULL;


--
-- Name: account_activations account_activations_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.account_activations
    ADD CONSTRAINT account_activations_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: device_commands device_commands_created_by_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_commands
    ADD CONSTRAINT device_commands_created_by_fkey FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: device_commands device_commands_dispositivo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_commands
    ADD CONSTRAINT device_commands_dispositivo_id_fkey FOREIGN KEY (dispositivo_id) REFERENCES public.devices(id) ON DELETE CASCADE;


--
-- Name: device_commands device_commands_docente_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_commands
    ADD CONSTRAINT device_commands_docente_id_fkey FOREIGN KEY (docente_id) REFERENCES public.professors(id) ON DELETE SET NULL;


--
-- Name: device_requests device_requests_dispositivo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.device_requests
    ADD CONSTRAINT device_requests_dispositivo_id_fkey FOREIGN KEY (dispositivo_id) REFERENCES public.devices(id) ON DELETE CASCADE;


--
-- Name: huellas_docente huellas_docente_dispositivo_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.huellas_docente
    ADD CONSTRAINT huellas_docente_dispositivo_id_fkey FOREIGN KEY (dispositivo_id) REFERENCES public.devices(id) ON DELETE CASCADE;


--
-- Name: huellas_docente huellas_docente_docente_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.huellas_docente
    ADD CONSTRAINT huellas_docente_docente_id_fkey FOREIGN KEY (docente_id) REFERENCES public.professors(id) ON DELETE RESTRICT;


--
-- Name: password_resets password_resets_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_resets
    ADD CONSTRAINT password_resets_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: professor_subjects professor_subjects_professor_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professor_subjects
    ADD CONSTRAINT professor_subjects_professor_id_fkey FOREIGN KEY (professor_id) REFERENCES public.professors(id) ON DELETE CASCADE;


--
-- Name: professor_subjects professor_subjects_subject_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.professor_subjects
    ADD CONSTRAINT professor_subjects_subject_id_fkey FOREIGN KEY (subject_id) REFERENCES public.subjects(id) ON DELETE CASCADE;


--
-- Name: requests requests_classroom_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.requests
    ADD CONSTRAINT requests_classroom_id_fkey FOREIGN KEY (classroom_id) REFERENCES public.classrooms(id) ON DELETE CASCADE;


--
-- Name: requests requests_professor_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.requests
    ADD CONSTRAINT requests_professor_id_fkey FOREIGN KEY (professor_id) REFERENCES public.professors(id) ON DELETE CASCADE;


--
-- Name: requests requests_schedule_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.requests
    ADD CONSTRAINT requests_schedule_id_fkey FOREIGN KEY (schedule_id) REFERENCES public.schedules(id) ON DELETE SET NULL;


--
-- Name: schedules schedules_career_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_career_id_fkey FOREIGN KEY (career_id) REFERENCES public.careers(id) ON DELETE SET NULL;


--
-- Name: schedules schedules_classroom_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_classroom_id_fkey FOREIGN KEY (classroom_id) REFERENCES public.classrooms(id) ON DELETE CASCADE;


--
-- Name: schedules schedules_professor_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_professor_id_fkey FOREIGN KEY (professor_id) REFERENCES public.professors(id) ON DELETE CASCADE;


--
-- Name: schedules schedules_subject_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schedules
    ADD CONSTRAINT schedules_subject_id_fkey FOREIGN KEY (subject_id) REFERENCES public.subjects(id) ON DELETE SET NULL;


--
-- Name: subjects subjects_career_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.subjects
    ADD CONSTRAINT subjects_career_id_fkey FOREIGN KEY (career_id) REFERENCES public.careers(id) ON DELETE CASCADE;


--
-- Name: tutorships tutorships_career_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tutorships
    ADD CONSTRAINT tutorships_career_id_fkey FOREIGN KEY (career_id) REFERENCES public.careers(id) ON DELETE CASCADE;


--
-- Name: tutorships tutorships_professor_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tutorships
    ADD CONSTRAINT tutorships_professor_id_fkey FOREIGN KEY (professor_id) REFERENCES public.professors(id) ON DELETE CASCADE;


--
-- Name: users users_professor_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_professor_id_fkey FOREIGN KEY (professor_id) REFERENCES public.professors(id) ON DELETE SET NULL;


--
-- PostgreSQL database dump complete
--

\unrestrict 3tKRysAnbS3JxhbZkI9bbfyt2Vih2gg6uN2KKdQd54vgkt0FmSUxbjszECX9Upf

