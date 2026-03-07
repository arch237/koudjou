<?php
/**
 * Populate Database with 20 Quiz Categories + 20 Questions Each
 * Total: 20 categories × 20 questions = 400 quiz questions
 */

session_start();
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';

require __DIR__ . '/../config/database.php';

echo "=== Populating Quiz Database ===\n\n";

// Define 20 categories with 20 questions each
$quizzes = [
    // 1. JavaScript Fundamentals
    [
        'title' => 'JavaScript Fundamentals',
        'description' => 'Master the core concepts of JavaScript programming',
        'category' => 'JavaScript',
        'difficulty' => 'beginner',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is JavaScript?', 'c' => 'A programming language for web development', 'i' => ['A database system', 'A CSS framework', 'A server-side language only']],
            ['q' => 'How do you declare a variable in JavaScript?', 'c' => 'var, let, or const', 'i' => ['variable', 'var_name', 'declare var']],
            ['q' => 'What is the correct syntax for a function?', 'c' => 'function myFunction() {}', 'i' => ['function: myFunction() {}', 'def myFunction() {}', 'func myFunction {}']],
            ['q' => 'What does "this" refer to in JavaScript?', 'c' => 'The object it belongs to', 'i' => ['The window object always', 'A keyword for loops', 'A string literal']],
            ['q' => 'How do you create an object in JavaScript?', 'c' => '{}', 'i' => ['[]', 'new Object', 'object()']],
            ['q' => 'What is the difference between == and ===?', 'c' => '=== checks type and value, == only checks value', 'i' => ['No difference', '== is faster', 'They check different things randomly']],
            ['q' => 'What is an arrow function?', 'c' => '() => {}', 'i' => ['A function with arrows', 'A compass direction', 'A type of loop']],
            ['q' => 'How do you access an object property?', 'c' => 'obj.property or obj["property"]', 'i' => ['obj-property', 'obj:property', 'obj property']],
            ['q' => 'What is the DOM?', 'c' => 'Document Object Model - the structure of an HTML document', 'i' => ['A JavaScript library', 'A database', 'A CSS property']],
            ['q' => 'How do you add an event listener?', 'c' => 'addEventListener()', 'i' => ['addEvent()', 'on()', 'bind()']],
            ['q' => 'What is a closure?', 'c' => 'A function with access to its outer scope', 'i' => ['A complete program', 'A type of object', 'An error handler']],
            ['q' => 'How do you iterate through an array?', 'c' => 'for, forEach, map, while', 'i' => ['repeat', 'loop', 'iterate']],
            ['q' => 'What is JSON?', 'c' => 'JavaScript Object Notation - a data format', 'i' => ['A JavaScript tool', 'A server', 'A database language']],
            ['q' => 'What is the purpose of async/await?', 'c' => 'Handle asynchronous operations more cleanly', 'i' => ['Pause program execution', 'Make code synchronous', 'Define variables']],
            ['q' => 'How do you handle errors in JavaScript?', 'c' => 'try...catch...finally', 'i' => ['error handling', 'if...else', 'catch block']],
            ['q' => 'What is a Promise?', 'c' => 'An object representing eventual completion of an async operation', 'i' => ['A guarantee type', 'A variable declaration', 'A callback']],
            ['q' => 'How do you make an HTTP request?', 'c' => 'fetch() or XMLHttpRequest', 'i' => ['http()', 'request()', 'get()']],
            ['q' => 'What is destructuring?', 'c' => 'Extracting values from objects or arrays', 'i' => ['Breaking an object', 'Removing properties', 'Deleting variables']],
            ['q' => 'How do you create a class in JavaScript?', 'c' => 'class ClassName {}', 'i' => ['Class: ClassName', 'new class:', 'class->']],
            ['q' => 'What is hoisting in JavaScript?', 'c' => 'Variables and functions are moved to top of scope', 'i' => ['Lifting code performance', 'Removing unused code', 'Optimizing memory']],
        ]
    ],
    
    // 2. React Essentials
    [
        'title' => 'React Essentials',
        'description' => 'Learn React basics - components, hooks, and state management',
        'category' => 'React',
        'difficulty' => 'intermediate',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is React?', 'c' => 'A JavaScript library for building user interfaces', 'i' => ['A framework for servers', 'A database', 'A CSS tool']],
            ['q' => 'What is a component in React?', 'c' => 'A reusable piece of UI', 'i' => ['A function', 'A library', 'A design pattern']],
            ['q' => 'What are props in React?', 'c' => 'Arguments passed to components', 'i' => ['Component properties only', 'HTML attributes', 'State variables']],
            ['q' => 'What is state in React?', 'c' => 'Data that can change and affect rendering', 'i' => ['Immutable data', 'Props passed around', 'A status indicator']],
            ['q' => 'What hook manages state?', 'c' => 'useState', 'i' => ['useEffect', 'useRef', 'useContext']],
            ['q' => 'What is useEffect used for?', 'c' => 'Side effects like API calls', 'i' => ['Rendering components', 'Managing props', 'Creating state']],
            ['q' => 'What is the virtual DOM?', 'c' => 'React\'s in-memory representation of the DOM', 'i' => ['The actual browser DOM', 'A separate website', 'A React library']],
            ['q' => 'How do you pass data to a child component?', 'c' => 'Through props', 'i' => ['Through state', 'Through context', 'Through events']],
            ['q' => 'What is conditional rendering?', 'c' => 'Rendering different content based on conditions', 'i' => ['Always rendering content', 'Hiding with CSS', 'Server-side logic']],
            ['q' => 'How do you handle forms in React?', 'c' => 'Controlled components with state', 'i' => ['HTML forms only', 'useRef hook', 'External libraries']],
            ['q' => 'What is a Hook?', 'c' => 'A function for using state and features in functional components', 'i' => ['A class method', 'An event listener', 'A styling tool']],
            ['q' => 'What is React.memo used for?', 'c' => 'Optimize component re-renders', 'i' => ['Store data', 'Manage state', 'Create refs']],
            ['q' => 'How do you prevent infinite loops with useEffect?', 'c' => 'Add a dependency array', 'i' => ['Use useCallback', 'Use useMemo', 'Create conditions']],
            ['q' => 'What is context in React?', 'c' => 'A way to pass data without prop drilling', 'i' => ['A component type', 'A hook', 'A design pattern']],
            ['q' => 'How do you update state in React?', 'c' => 'Using setState or state setter functions', 'i' => ['Directly modifying state', 'Using the DOM', 'Through props']],
            ['q' => 'What is a custom Hook?', 'c' => 'A JavaScript function that uses hooks', 'i' => ['A built-in React hook', 'A component', 'A library']],
            ['q' => 'How do you handle lists in React?', 'c' => 'Using the map() function with keys', 'i' => ['Using forEach', 'Using for loops', 'Using links']],
            ['q' => 'What is React Suspense?', 'c' => 'For handling async operations', 'i' => ['A performance tool', 'A state management tool', 'A styling tool']],
            ['q' => 'How do you handle errors in React?', 'c' => 'Error boundaries', 'i' => ['Try-catch blocks', 'Console.log', 'Error props']],
            ['q' => 'What is useMemo used for?', 'c' => 'Memoize expensive calculations', 'i' => ['Store state', 'Handle effects', 'Manage refs']],
        ]
    ],

    // 3. Python Basics
    [
        'title' => 'Python Basics',
        'description' => 'Introduction to Python programming',
        'category' => 'Python',
        'difficulty' => 'beginner',
        'duration' => 40,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is Python?', 'c' => 'A high-level, interpreted programming language', 'i' => ['A web framework', 'A database', 'A server']],
            ['q' => 'How do you print in Python?', 'c' => 'print()', 'i' => ['printf()', 'echo', 'display()']],
            ['q' => 'What is an indentation in Python?', 'c' => 'Spaces used to define code blocks', 'i' => ['A variable type', 'A comment', 'A function']],
            ['q' => 'How do you create a variable?', 'c' => 'variable = value', 'i' => ['var variable', 'let variable', 'variable: value']],
            ['q' => 'What are Python data types?', 'c' => 'int, str, float, bool, list, dict, tuple', 'i' => ['int, string, number', 'text, number', 'array, object']],
            ['q' => 'How do you create a list?', 'c' => 'my_list = [1, 2, 3]', 'i' => ['my_list = (1, 2, 3)', 'my_list = {1, 2, 3}', 'list my_list = [1, 2, 3]']],
            ['q' => 'What is a dictionary in Python?', 'c' => 'A collection of key-value pairs', 'i' => ['A sorted list', 'A set of values', 'A string collection']],
            ['q' => 'How do you create a function?', 'c' => 'def function_name():', 'i' => ['function function_name() {}', 'func create_function()', 'Function() {}']],
            ['q' => 'What is a loop in Python?', 'c' => 'A way to repeat code', 'i' => ['A function call', 'A variable', 'A list']],
            ['q' => 'What are the two main loops?', 'c' => 'for and while', 'i' => ['do and while', 'repeat and loop', 'each and all']],
            ['q' => 'What is an if statement?', 'c' => 'Conditional statement to execute code', 'i' => ['A loop', 'A variable', 'A function']],
            ['q' => 'What is a class?', 'c' => 'A blueprint for creating objects', 'i' => ['A function', 'A module', 'A library']],
            ['q' => 'How do you import a module?', 'c' => 'import module_name', 'i' => ['include module_name', 'use module_name', 'require module_name']],
            ['q' => 'What is a string in Python?', 'c' => 'Text data enclosed in quotes', 'i' => ['A list of characters', 'A number', 'A boolean']],
            ['q' => 'How do you slice a list?', 'c' => 'list[start:end]', 'i' => ['list.slice()', 'list[start-end]', 'list.subarray()']],
            ['q' => 'What is exception handling?', 'c' => 'Using try-except to handle errors', 'i' => ['Avoiding errors', 'Debugging code', 'Testing code']],
            ['q' => 'How do you create a tuple?', 'c' => 'my_tuple = (1, 2, 3)', 'i' => ['my_tuple = [1, 2, 3]', 'my_tuple = {1, 2, 3}', 'tuple(1, 2, 3)']],
            ['q' => 'What is a set in Python?', 'c' => 'Unordered collection of unique items', 'i' => ['An ordered list', 'A key-value map', 'A string collection']],
            ['q' => 'How do you check if something exists?', 'c' => 'Using "in" operator', 'i' => ['Using "has" operator', 'Using "exists" operator', 'Using find() method']],
            ['q' => 'What is None in Python?', 'c' => 'Represents nothing or null value', 'i' => ['An empty string', 'A zero number', 'A false value']],
        ]
    ],

    // 4. CSS & Styling
    [
        'title' => 'CSS & Styling',
        'description' => 'Master CSS for beautiful web design',
        'category' => 'CSS',
        'difficulty' => 'beginner',
        'duration' => 35,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What does CSS stand for?', 'c' => 'Cascading Style Sheets', 'i' => ['Computer Style System', 'Coding Style Sheet', 'Color Styling Standard']],
            ['q' => 'How do you add CSS to HTML?', 'c' => '<link rel="stylesheet" href="style.css">', 'i' => ['<css href="style.css">', '<style src="style.css">', '<import "style.css">']],
            ['q' => 'What is a CSS selector?', 'c' => 'A pattern to select HTML elements', 'i' => ['An HTML element', 'A property', 'A value']],
            ['q' => 'What is the box model?', 'c' => 'Margin, border, padding, and content', 'i' => ['A type of layout', 'A grid system', 'A display property']],
            ['q' => 'What is flexbox?', 'c' => 'A layout method for flexible arrangements', 'i' => ['A JavaScript library', 'A grid system', 'A font property']],
            ['q' => 'How do you center content with flexbox?', 'c' => 'justify-content and align-items', 'i' => ['text-align: center', 'margin: auto', 'position: center']],
            ['q' => 'What is CSS Grid?', 'c' => 'A 2D layout system for rows and columns', 'i' => ['A table layout', 'A flexbox alternative', 'A positioning method']],
            ['q' => 'How do you make something responsive?', 'c' => 'Using media queries', 'i' => ['Using pixel values', 'Using JavaScript', 'Using percentages only']],
            ['q' => 'What is a media query?', 'c' => 'CSS rule that applies to different screen sizes', 'i' => ['A request for media files', 'A query in CSS', 'A responsive image']],
            ['q' => 'What is z-index?', 'c' => 'Controls the stacking order of elements', 'i' => ['A width property', 'A color property', 'A positioning method']],
            ['q' => 'How do you add transparency?', 'c' => 'Using opacity or rgba', 'i' => ['Using transparency property', 'Using alpha channel', 'Using filter']],
            ['q' => 'What is a pseudo-class?', 'c' => ':hover, :active, :focus, etc.', 'i' => ['A CSS class', 'An HTML element', 'A JavaScript function']],
            ['q' => 'What is a CSS variable?', 'c' => '--variable-name', 'i' => ['$variable', '@variable', '#variable']],
            ['q' => 'How do you add rounded corners?', 'c' => 'border-radius', 'i' => ['round-corners', 'border-corner', 'edge-radius']],
            ['q' => 'What is display: flex?', 'c' => 'Creates a flex container', 'i' => ['Makes text flexed', 'Creates a flexible shape', 'Aligns items']],
            ['q' => 'How do you add shadows?', 'c' => 'box-shadow or text-shadow', 'i' => ['shadow property', 'shade property', 'drop-shadow']],
            ['q' => 'What is white-space property?', 'c' => 'Controls how whitespace is handled', 'i' => ['Adds empty space', 'Removes spaces', 'Creates gaps']],
            ['q' => 'How do you create gradients?', 'c' => 'linear-gradient() or radial-gradient()', 'i' => ['gradient property', 'color-blend', 'transition property']],
            ['q' => 'What is position property?', 'c' => 'static, relative, absolute, fixed, sticky', 'i' => ['top, left, right, bottom', 'align, distribute', 'flow, block']],
            ['q' => 'How do you make images responsive?', 'c' => 'max-width: 100%, height: auto', 'i' => ['width: 100%', 'object-fit', 'scale property']],
        ]
    ],

    // 5. HTML Essentials
    [
        'title' => 'HTML Essentials',
        'description' => 'Learn HTML fundamentals for web development',
        'category' => 'HTML',
        'difficulty' => 'beginner',
        'duration' => 30,
        'passing_score' => 75,
        'questions' => [
            ['q' => 'What does HTML stand for?', 'c' => 'HyperText Markup Language', 'i' => ['Home Tool Markup Language', 'Hyperlink and Text Markup', 'Help Text Markup Language']],
            ['q' => 'What is the basic structure?', 'c' => '<html><head><body></body></head></html>', 'i' => ['<doc><header><content></content></header></doc>', '<html><title><content></content></html>', '<page><info><body></body></page>']],
            ['q' => 'What is the purpose of <head>?', 'c' => 'Contains metadata and links', 'i' => ['Contains page title', 'Contains page content', 'Contains navigation']],
            ['q' => 'What tag creates headings?', 'c' => '<h1> to <h6>', 'i' => ['<heading>', '<title>', '<h>']],
            ['q' => 'How do you create a paragraph?', 'c' => '<p></p>', 'i' => ['<paragraph></paragraph>', '<text></text>', '<line></line>']],
            ['q' => 'What tag creates links?', 'c' => '<a href=""></a>', 'i' => ['<link href="">', '<url>', '<navigate>']],
            ['q' => 'How do you insert images?', 'c' => '<img src="" alt="">', 'i' => ['<image src="">', '<picture src="">', '<media src="">']],
            ['q' => 'What tag creates lists?', 'c' => '<ul> for unordered, <ol> for ordered', 'i' => ['<list>', '<items>', '<li>']],
            ['q' => 'How do you create a table?', 'c' => '<table><tr><td></td></tr></table>', 'i' => ['<table><row><cell></cell></row></table>', '<grid>', '<matrix>']],
            ['q' => 'What is semantic HTML?', 'c' => 'Using tags that describe meaning', 'i' => ['Using division tags', 'Using styling tags', 'Using all tags']],
            ['q' => 'What is <section>?', 'c' => 'A container for thematic content', 'i' => ['A div for styling', 'A header element', 'A navigation bar']],
            ['q' => 'What is <article>?', 'c' => 'Independent content section', 'i' => ['A type of heading', 'A paragraph container', 'A page section']],
            ['q' => 'What is <nav>?', 'c' => 'Container for navigation links', 'i' => ['A menu bar', 'A link container', 'A list of items']],
            ['q' => 'How do you create forms?', 'c' => '<form><input><button></form>', 'i' => ['<form><field><submit></form>', '<input>', '<form><text></form>']],
            ['q' => 'What is <input>?', 'c' => 'An element for user input', 'i' => ['A tag for importing files', 'A data element', 'A form container']],
            ['q' => 'What types of inputs exist?', 'c' => 'text, email, password, checkbox, radio, etc.', 'i' => ['string, number, boolean', 'single, multiple, complex', 'text, numeric, special']],
            ['q' => 'What is <textarea>?', 'c' => 'Multi-line text input', 'i' => ['Single line text', 'Text formatting', 'Text alignment']],
            ['q' => 'What is <label>?', 'c' => 'Describes input fields', 'i' => ['Tags an element', 'Names a variable', 'Creates text']],
            ['q' => 'What is <button>?', 'c' => 'Creates a clickable button', 'i' => ['A link element', 'An input type', 'A form wrapper']],
            ['q' => 'What is the DOCTYPE?', 'c' => 'Declares the HTML version', 'i' => ['Declares the language', 'Declares the encoding', 'Declares the browser']],
        ]
    ],

    // 6. Database & SQL
    [
        'title' => 'Database & SQL',
        'description' => 'Master SQL for data management',
        'category' => 'Database',
        'difficulty' => 'intermediate',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is SQL?', 'c' => 'Structured Query Language for databases', 'i' => ['Structured Query List', 'System Query Language', 'Simple Question Language']],
            ['q' => 'What does SELECT do?', 'c' => 'Retrieves data from tables', 'i' => ['Selects a database', 'Selects a column', 'Selects rows']],
            ['q' => 'How do you filter data?', 'c' => 'Using WHERE clause', 'i' => ['Using FILTER clause', 'Using IF clause', 'Using SELECT']],
            ['q' => 'What is JOIN?', 'c' => 'Combines rows from multiple tables', 'i' => ['Combines columns', 'Merges databases', 'Joins strings']],
            ['q' => 'What types of JOIN exist?', 'c' => 'INNER, LEFT, RIGHT, FULL', 'i' => ['TOP, BOTTOM, MIDDLE', 'FIRST, LAST, ALL', 'PRIMARY, SECONDARY']],
            ['q' => 'How do you sort data?', 'c' => 'ORDER BY clause', 'i' => ['SORT BY', 'ARRANGE BY', 'RANK BY']],
            ['q' => 'What is GROUP BY?', 'c' => 'Groups rows by column values', 'i' => ['Groups columns', 'Creates groups', 'Separates data']],
            ['q' => 'What is HAVING?', 'c' => 'Filters groups after GROUP BY', 'i' => ['Filters rows', 'Filters columns', 'Filters conditions']],
            ['q' => 'What is aggregate function?', 'c' => 'COUNT, SUM, AVG, MAX, MIN', 'i' => ['JOIN, UNION', 'INSERT, UPDATE', 'CREATE, DROP']],
            ['q' => 'How do you insert data?', 'c' => 'INSERT INTO table VALUES ()', 'i' => ['ADD TABLE VALUES', 'SET TABLE VALUES', 'CREATE VALUES']],
            ['q' => 'How do you update data?', 'c' => 'UPDATE table SET column = value', 'i' => ['MODIFY table', 'CHANGE table', 'ALTER table VALUES']],
            ['q' => 'How do you delete data?', 'c' => 'DELETE FROM table WHERE condition', 'i' => ['DROP data', 'REMOVE FROM table', 'CLEAR table']],
            ['q' => 'What is a PRIMARY KEY?', 'c' => 'Unique identifier for each row', 'i' => ['The first column', 'A required column', 'An indexed column']],
            ['q' => 'What is FOREIGN KEY?', 'c' => 'References a PRIMARY KEY in another table', 'i' => ['A unique key', 'A secondary key', 'An indexed column']],
            ['q' => 'What is UNION?', 'c' => 'Combines results of multiple queries', 'i' => ['Joins tables', 'Merges columns', 'Combines databases']],
            ['q' => 'What is subquery?', 'c' => 'A query within another query', 'i' => ['A main query', 'A nested table', 'A merged query']],
            ['q' => 'What is INDEX?', 'c' => 'Speeds up data retrieval', 'i' => ['A column list', 'A table reference', 'A data type']],
            ['q' => 'What is transaction?', 'c' => 'A sequence of database operations', 'i' => ['A single query', 'A batch process', 'A restore point']],
            ['q' => 'What is normalization?', 'c' => 'Organizing data to reduce redundancy', 'i' => ['Creating indexes', 'Adding constraints', 'Partitioning tables']],
            ['q' => 'What is LIKE operator?', 'c' => 'Searches for patterns in text', 'i' => ['Checks similarity', 'Filters by type', 'Compares values']],
        ]
    ],

    // 7. Git & Version Control
    [
        'title' => 'Git & Version Control',
        'description' => 'Learn Git for collaborative development',
        'category' => 'DevOps',
        'difficulty' => 'intermediate',
        'duration' => 40,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is Git?', 'c' => 'A distributed version control system', 'i' => ['A coding language', 'A project management tool', 'A collaboration platform']],
            ['q' => 'How do you initialize a repository?', 'c' => 'git init', 'i' => ['git create', 'git start', 'git new']],
            ['q' => 'What is a commit?', 'c' => 'A snapshot of code changes', 'i' => ['A saved file', 'A code backup', 'A version tag']],
            ['q' => 'How do you stage files?', 'c' => 'git add', 'i' => ['git stage', 'git prepare', 'git select']],
            ['q' => 'How do you commit changes?', 'c' => 'git commit -m "message"', 'i' => ['git save', 'git push', 'git submit']],
            ['q' => 'What is a branch?', 'c' => 'A separate line of development', 'i' => ['A copy of the project', 'A folder structure', 'A commit history']],
            ['q' => 'How do you create a branch?', 'c' => 'git branch branch-name', 'i' => ['git new branch', 'git create branch', 'git add branch']],
            ['q' => 'How do you switch branches?', 'c' => 'git checkout branch-name', 'i' => ['git switch', 'git move', 'git select']],
            ['q' => 'What is merge?', 'c' => 'Combines changes from one branch to another', 'i' => ['Splits a branch', 'Deletes a branch', 'Renames a branch']],
            ['q' => 'How do you merge branches?', 'c' => 'git merge branch-name', 'i' => ['git combine', 'git join', 'git integrate']],
            ['q' => 'What is a conflict?', 'c' => 'Changes that clash when merging', 'i' => ['A merge error', 'A commit issue', 'A branch problem']],
            ['q' => 'How do you push code?', 'c' => 'git push', 'i' => ['git upload', 'git send', 'git submit']],
            ['q' => 'How do you pull code?', 'c' => 'git pull', 'i' => ['git download', 'git fetch', 'git get']],
            ['q' => 'What is a remote?', 'c' => 'A version of repository on another server', 'i' => ['A shared folder', 'A cloud service', 'A backup location']],
            ['q' => 'What is GitHub?', 'c' => 'A hosting service for Git repositories', 'i' => ['A version control system', 'A coding platform', 'A backup service']],
            ['q' => 'How do you clone a repository?', 'c' => 'git clone URL', 'i' => ['git copy', 'git download', 'git fork']],
            ['q' => 'What is a pull request?', 'c' => 'A request to merge branch changes', 'i' => ['A merge command', 'A branch update', 'A code review']],
            ['q' => 'How do you see commit history?', 'c' => 'git log', 'i' => ['git history', 'git commits', 'git changes']],
            ['q' => 'What is .gitignore?', 'c' => 'File listing items to ignore', 'i' => ['A Git command', 'A repository file', 'A branch setting']],
            ['q' => 'How do you revert a commit?', 'c' => 'git revert commit-hash', 'i' => ['git undo', 'git reset', 'git restore']],
        ]
    ],

    // 8. Web Security
    [
        'title' => 'Web Security',
        'description' => 'Protect applications from security threats',
        'category' => 'Security',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is XSS?', 'c' => 'Cross-Site Scripting - injecting malicious scripts', 'i' => ['Extra String Security', 'XML Site Script', 'Cross String eXchange']],
            ['q' => 'What is SQL Injection?', 'c' => 'Inserting malicious SQL into inputs', 'i' => ['SQL error injection', 'Query injection', 'Code injection']],
            ['q' => 'What is CSRF?', 'c' => 'Cross-Site Request Forgery - unauthorized actions', 'i' => ['Cross-Server File Request', 'Cascading Site Request', 'Cross-Secure Request']],
            ['q' => 'How do you prevent XSS?', 'c' => 'Sanitize and escape user input', 'i' => ['Use HTTPS', 'Validate data types', 'Use encryption']],
            ['q' => 'How do you prevent SQL Injection?', 'c' => 'Use parameterized queries', 'i' => ['Validate inputs', 'Use encryption', 'Check data types']],
            ['q' => 'What is HTTPS?', 'c' => 'Secure version of HTTP with encryption', 'i' => ['HTTP with Security', 'Hypertext Template Protocol Secure', 'Hidden Transmission Protocol']],
            ['q' => 'What is SSL/TLS?', 'c' => 'Protocols for secure communication', 'i' => ['Secure Socket Layer', 'Transport Layer Security', 'Secure String Language']],
            ['q' => 'What is authentication?', 'c' => 'Verifying user identity', 'i' => ['Authorizing access', 'Encrypting data', 'Validating input']],
            ['q' => 'What is authorization?', 'c' => 'Determining what users can do', 'i' => ['Verifying identity', 'Encrypting password', 'Creating accounts']],
            ['q' => 'What is password hashing?', 'c' => 'Converting passwords to non-reversible values', 'i' => ['Encrypting passwords', 'Storing passwords', 'Salting passwords']],
            ['q' => 'What is a salt?', 'c' => 'Random data added to password before hashing', 'i' => ['A hashing algorithm', 'An encryption key', 'A security protocol']],
            ['q' => 'What is Two-Factor Authentication?', 'c' => '2FA - two verification methods', 'i' => ['Double password', 'Two login attempts', 'Dual encryption']],
            ['q' => 'What is OWASP?', 'c' => 'Organization tracking web security risks', 'i' => ['A web framework', 'A security tool', 'A hacking method']],
            ['q' => 'What is Content Security Policy?', 'c' => 'CSP - controls resource loading', 'i' => ['Content Security Protocol', 'Content Sharing Policy', 'Certificate Security Program']],
            ['q' => 'How do you secure APIs?', 'c' => 'Use authentication, HTTPS, rate limiting', 'i' => ['Use encryption only', 'Validate requests', 'Check IP addresses']],
            ['q' => 'What is CORS?', 'c' => 'Cross-Origin Resource Sharing - browser security', 'i' => ['Corporate Online Resource System', 'Certificate Origin Request', 'Collaborative Resource System']],
            ['q' => 'What is a Web Application Firewall?', 'c' => 'WAF - filters malicious traffic', 'i' => ['A network firewall', 'A security software', 'A proxy server']],
            ['q' => 'What is vulnerability scanning?', 'c' => 'Identifying security weaknesses', 'i' => ['Finding bugs', 'Testing code', 'Reviewing logic']],
            ['q' => 'What is penetration testing?', 'c' => 'Simulating attacks to find weaknesses', 'i' => ['Finding code issues', 'Testing performance', 'Checking security']],
            ['q' => 'What is data encryption?', 'c' => 'Converting data to unreadable format', 'i' => ['Hashing data', 'Compressing data', 'Encoding data']],
        ]
    ],

    // 9. REST APIs
    [
        'title' => 'REST APIs',
        'description' => 'Design and build RESTful web services',
        'category' => 'Web Services',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is REST?', 'c' => 'Representational State Transfer - architecture style', 'i' => ['Response Standard Transfer', 'Remote Exchange Service Technology', 'Resource Exchange System Timestamp']],
            ['q' => 'What is an API?', 'c' => 'Application Programming Interface for communication', 'i' => ['Application Process Integration', 'Applied Programming Instruction', 'Automated Processing Interface']],
            ['q' => 'What is HTTP?', 'c' => 'HyperText Transfer Protocol for web requests', 'i' => ['Hyperlink Transport Path', 'Hyper Template Text Protocol', 'High-order Text Transfer']],
            ['q' => 'What are HTTP methods?', 'c' => 'GET, POST, PUT, DELETE, PATCH', 'i' => ['REQUEST, SEND, UPDATE, REMOVE', 'READ, WRITE, MODIFY, ERASE', 'FETCH, SUBMIT, CHANGE, DROP']],
            ['q' => 'What does GET do?', 'c' => 'Retrieves data without side effects', 'i' => ['Inserts data', 'Updates data', 'Deletes data']],
            ['q' => 'What does POST do?', 'c' => 'Creates new resources', 'i' => ['Retrieves resources', 'Updates resources', 'Deletes resources']],
            ['q' => 'What does PUT do?', 'c' => 'Updates existing resources', 'i' => ['Creates resources', 'Replaces resources', 'Modifies partially']],
            ['q' => 'What does DELETE do?', 'c' => 'Removes resources', 'i' => ['Archives resources', 'Hides resources', 'Temporarily removes']],
            ['q' => 'What is PATCH?', 'c' => 'Partially updates resources', 'i' => ['Fixes bugs', 'Updates completely', 'Creates versions']],
            ['q' => 'What is REST constraint?', 'c' => 'Rules REST must follow', 'i' => ['A security requirement', 'A performance guideline', 'An optional feature']],
            ['q' => 'What are REST constraints?', 'c' => 'Client-server, Stateless, Cacheable, Uniform', 'i' => ['Required, Validated, Secure, Encrypted', 'Scalable, Fast, Simple, Standard']],
            ['q' => 'What is URI?', 'c' => 'Uniform Resource Identifier for resources', 'i' => ['Unique Request Interface', 'Universal Resource Integration', 'User Resource Information']],
            ['q' => 'How should resources be named?', 'c' => 'Nouns representing resources', 'i' => ['Verbs for actions', 'Adjectives describing', 'Any words']],
            ['q' => 'What is status code?', 'c' => 'Response number indicating result', 'i' => ['Request number', 'Error message', 'Server identifier']],
            ['q' => 'What do 2xx codes mean?', 'c' => 'Success responses', 'i' => ['Client errors', 'Server errors', 'Redirects']],
            ['q' => 'What do 4xx codes mean?', 'c' => 'Client errors', 'i' => ['Server errors', 'Success responses', 'Redirects']],
            ['q' => 'What do 5xx codes mean?', 'c' => 'Server errors', 'i' => ['Client errors', 'Success responses', 'Request issues']],
            ['q' => 'What is JSON?', 'c' => 'Lightweight data interchange format', 'i' => ['A query language', 'A markup language', 'A programming language']],
            ['q' => 'How do you document APIs?', 'c' => 'Swagger/OpenAPI, Postman, etc.', 'i' => ['Code comments', 'README files', 'Wiki pages']],
            ['q' => 'What is rate limiting?', 'c' => 'Restricting requests per time period', 'i' => ['Limiting response time', 'Caching responses', 'Throttling bandwidth']],
        ]
    ],

    // 10. Performance Optimization
    [
        'title' => 'Performance Optimization',
        'description' => 'Optimize web application performance',
        'category' => 'Performance',
        'difficulty' => 'advanced',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is performance optimization?', 'c' => 'Making applications faster and efficient', 'i' => ['Reducing features', 'Simplifying code', 'Limiting users']],
            ['q' => 'What is caching?', 'c' => 'Storing frequently used data temporarily', 'i' => ['Compressing data', 'Encrypting data', 'Backing up data']],
            ['q' => 'What is Page Speed Insights?', 'c' => 'Google tool for measuring page performance', 'i' => ['A browser extension', 'A performance library', 'A testing framework']],
            ['q' => 'What is lazy loading?', 'c' => 'Loading resources only when needed', 'i' => ['Delaying all loads', 'Loading everything first', 'Random loading']],
            ['q' => 'What is minification?', 'c' => 'Removing unnecessary characters from code', 'i' => ['Reducing features', 'Organizing code', 'Compressing files']],
            ['q' => 'What is gzip compression?', 'c' => 'Reducing file size for transmission', 'i' => ['Encrypting files', 'Archiving files', 'Zipping folders']],
            ['q' => 'What is CDN?', 'c' => 'Content Delivery Network for faster distribution', 'i' => ['Cloud Data Network', 'Content Database Network', 'Cache Distribution Node']],
            ['q' => 'What is bundle splitting?', 'c' => 'Dividing code into smaller chunks', 'i' => ['Combining files', 'Separating concerns', 'Organizing imports']],
            ['q' => 'What is tree shaking?', 'c' => 'Removing unused code from bundles', 'i' => ['Cleaning code', 'Optimizing loops', 'Refactoring code']],
            ['q' => 'What is code splitting?', 'c' => 'Loading code in smaller pieces', 'i' => ['Dividing codebase', 'Organizing modules', 'Breaking functions']],
            ['q' => 'What is image optimization?', 'c' => 'Reducing image file sizes', 'i' => ['Resizing images', 'Changing formats', 'Adding filters']],
            ['q' => 'What are web workers?', 'c' => 'Running JavaScript off main thread', 'i' => ['Managing DOM', 'Handling events', 'Rendering UI']],
            ['q' => 'What is debouncing?', 'c' => 'Preventing function calls too frequently', 'i' => ['Clearing cache', 'Optimizing loops', 'Reducing requests']],
            ['q' => 'What is throttling?', 'c' => 'Limiting function calls per time unit', 'i' => ['Reducing file size', 'Compressing data', 'Delaying execution']],
            ['q' => 'What is memoization?', 'c' => 'Caching function results', 'i' => ['Storing variables', 'Optimizing loops', 'Reducing complexity']],
            ['q' => 'What is virtual scrolling?', 'c' => 'Rendering only visible items', 'i' => ['Infinite scrolling', 'Smooth scrolling', 'Scroll animation']],
            ['q' => 'What is request batching?', 'c' => 'Combining multiple requests', 'i' => ['Delaying requests', 'Caching requests', 'Queuing requests']],
            ['q' => 'What is prefetching?', 'c' => 'Loading resources before needed', 'i' => ['Caching resources', 'Compressing resources', 'Optimizing resources']],
            ['q' => 'What is preloading?', 'c' => 'Loading critical resources early', 'i' => ['Caching content', 'Delaying load', 'Loading all']],
            ['q' => 'What is Service Worker?', 'c' => 'JavaScript running in background for caching', 'i' => ['A web server', 'A API handler', 'A database worker']],
        ]
    ],

    // 11. JavaScript Advanced
    [
        'title' => 'JavaScript Advanced',
        'description' => 'Deep dive into advanced JavaScript concepts',
        'category' => 'JavaScript',
        'difficulty' => 'advanced',
        'duration' => 55,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is prototype?', 'c' => 'Object from which others inherit properties', 'i' => ['A design pattern', 'A function type', 'An object method']],
            ['q' => 'What is prototype chain?', 'c' => 'Series of objects linked via prototypes', 'i' => ['A chain of functions', 'A series of arrays', 'A linked list']],
            ['q' => 'What is bind()?', 'c' => 'Creates function with bound "this" context', 'i' => ['Connects functions', 'Merges objects', 'Links functions']],
            ['q' => 'What is call()?', 'c' => 'Invokes function with specific "this"', 'i' => ['Calls a function', 'Connects to function', 'Joins functions']],
            ['q' => 'What is apply()?', 'c' => 'Invokes function with array of arguments', 'i' => ['Applies rules', 'Assigns values', 'Processes array']],
            ['q' => 'What is Symbol?', 'c' => 'Unique identifier that cannot be duplicated', 'i' => ['A symbolic reference', 'A data type', 'A marker']],
            ['q' => 'What is WeakMap?', 'c' => 'Map holding weak references to objects', 'i' => ['A lighter map', 'A temporary map', 'A reference map']],
            ['q' => 'What is WeakSet?', 'c' => 'Set holding weak references', 'i' => ['A lightweight set', 'A temporary set', 'A reference set']],
            ['q' => 'What is Proxy?', 'c' => 'Object that intercepts operations', 'i' => ['A wrapper object', 'A delegate object', 'An intermediary']],
            ['q' => 'What is Reflect?', 'c' => 'Object for interceptable operations metadata', 'i' => ['A mirroring object', 'A reflection API', 'A metadata object']],
            ['q' => 'What is Generator?', 'c' => 'Function that can pause and resume', 'i' => ['A function factory', 'An iterator', 'An async function']],
            ['q' => 'What is yield?', 'c' => 'Pauses generator and returns value', 'i' => ['Returns from function', 'Stops execution', 'Produces value']],
            ['q' => 'What is async/await advantage?', 'c' => 'Cleaner syntax than promises', 'i' => ['Faster execution', 'Better memory usage', 'Automatic caching']],
            ['q' => 'What is event delegation?', 'c' => 'Handling events on parent element', 'i' => ['Multiple event handlers', 'Nested listeners', 'Event bubbling']],
            ['q' => 'What is event bubbling?', 'c' => 'Event propagates from child to parent', 'i' => ['Event spreading', 'Event triggering', 'Event capturing']],
            ['q' => 'What is event capturing?', 'c' => 'Event propagates from parent to child', 'i' => ['Event bubbling', 'Event triggering', 'Phase 1 of event']],
            ['q' => 'What is IIFE?', 'c' => 'Immediately Invoked Function Expression', 'i' => ['A function definition', 'An event handler', 'A callback']],
            ['q' => 'What is Object.freeze()?', 'c' => 'Prevents object modification', 'i' => ['Clones object', 'Saves object', 'Seals object']],
            ['q' => 'What is Object.seal()?', 'c' => 'Prevents adding/removing properties', 'i' => ['Prevents all changes', 'Freezes object', 'Copies object']],
            ['q' => 'What is getters and setters?', 'c' => 'Custom get/set property access', 'i' => ['Getting and setting values', 'Adding methods', 'Managing access']],
        ]
    ],

    // 12. TypeScript
    [
        'title' => 'TypeScript',
        'description' => 'Learn TypeScript for type-safe development',
        'category' => 'TypeScript',
        'difficulty' => 'intermediate',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is TypeScript?', 'c' => 'JavaScript with static typing', 'i' => ['A JavaScript framework', 'A web server', 'A database language']],
            ['q' => 'What is type annotation?', 'c' => 'Declaring variable type: let x: string', 'i' => ['A type comment', 'A runtime check', 'A validation rule']],
            ['q' => 'What is interface?', 'c' => 'Contract defining object structure', 'i' => ['An abstract class', 'A type alias', 'A class blueprint']],
            ['q' => 'What is type alias?', 'c' => 'Defining a type with type keyword', 'i' => ['An interface copy', 'A variable alias', 'A function type']],
            ['q' => 'What is enum?', 'c' => 'Named constant values', 'i' => ['An enumeration', 'A list of items', 'A type group']],
            ['q' => 'What is union type?', 'c' => 'Variable can be multiple types', 'i' => ['A connected type', 'A combined type', 'An optional type']],
            ['q' => 'What is intersection type?', 'c' => 'Combines multiple types', 'i' => ['Overlapping types', 'Merged types', 'Shared types']],
            ['q' => 'What is generics?', 'c' => 'Type-safe function/class with flexible types', 'i' => ['General types', 'Default types', 'Any types']],
            ['q' => 'What is partial type?', 'c' => 'Makes all properties optional', 'i' => ['Partial object', 'Incomplete type', 'Optional properties']],
            ['q' => 'What is readonly?', 'c' => 'Makes properties immutable', 'i' => ['Read-only access', 'No modifications', 'Protected property']],
            ['q' => 'What is utility types?', 'c' => 'Built-in types like Partial, Pick, Omit', 'i' => ['Helper types', 'Custom types', 'Modifier types']],
            ['q' => 'What is type guard?', 'c' => 'Runtime check narrowing type', 'i' => ['A type check', 'A validation', 'A condition']],
            ['q' => 'What is abstract class?', 'c' => 'Cannot be instantiated directly', 'i' => ['A base class', 'An interface', 'A template']],
            ['q' => 'What is access modifier?', 'c' => 'public, private, protected', 'i' => ['Class properties', 'Method types', 'Variable scope']],
            ['q' => 'What is static member?', 'c' => 'Belongs to class, not instances', 'i' => ['A constant', 'A parameter', 'A property']],
            ['q' => 'What is decorator?', 'c' => 'Function modifying class/method behavior', 'i' => ['A design pattern', 'A syntax feature', 'An annotation']],
            ['q' => 'What is conditional type?', 'c' => 'Type based on condition', 'i' => ['An if statement', 'A ternary type', 'A query type']],
            ['q' => 'What is mapped type?', 'c' => 'Creates type from existing type', 'i' => ['A transforming type', 'A converted type', 'A derived type']],
            ['q' => 'What is type assertion?', 'c' => 'Telling compiler about a type: as Type', 'i' => ['Confirming value', 'Checking type', 'Validating type']],
            ['q' => 'What is index signature?', 'c' => 'Defining dynamic properties type', 'i' => ['Array indexing', 'Object property', 'Key-value pairs']],
        ]
    ],

    // 13. Node.js & Express
    [
        'title' => 'Node.js & Express',
        'description' => 'Backend development with Node.js and Express',
        'category' => 'Backend',
        'difficulty' => 'intermediate',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is Node.js?', 'c' => 'JavaScript runtime for server-side execution', 'i' => ['A JavaScript library', 'A web framework', 'A markup language']],
            ['q' => 'What is npm?', 'c' => 'Node Package Manager for dependencies', 'i' => ['A programming language', 'A Node.js framework', 'A package installer']],
            ['q' => 'What is package.json?', 'c' => 'File containing project metadata and dependencies', 'i' => ['A configuration file', 'A code file', 'A manifest file']],
            ['q' => 'What is Express?', 'c' => 'Node.js web application framework', 'i' => ['A JavaScript library', 'A package manager', 'A runtime']],
            ['q' => 'How do you create a server in Express?', 'c' => 'app.listen(port)', 'i' => ['app.start()', 'app.run()', 'app.serve()']],
            ['q' => 'What is middleware?', 'c' => 'Functions processing request/response', 'i' => ['A JavaScript function', 'A router', 'A controller']],
            ['q' => 'How do you use middleware?', 'c' => 'app.use(middleware)', 'i' => ['app.add()', 'app.apply()', 'app.inject()']],
            ['q' => 'What is routing?', 'c' => 'Mapping URLs to handlers', 'i' => ['Directing requests', 'Sending responses', 'Managing paths']],
            ['q' => 'How do you define routes?', 'c' => 'app.get(), app.post(), etc.', 'i' => ['app.route()', 'app.handle()', 'app.response()']],
            ['q' => 'What is req object?', 'c' => 'Contains request data', 'i' => ['Response object', 'Request function', 'Request class']],
            ['q' => 'What is res object?', 'c' => 'Used to send responses', 'i' => ['Request object', 'Response class', 'Response function']],
            ['q' => 'What is next function?', 'c' => 'Passes control to next middleware', 'i' => ['Continues execution', 'Moves to next route', 'Ends response']],
            ['q' => 'What is error handling middleware?', 'c' => 'Middleware with 4 parameters for errors', 'i' => ['Error catching middleware', 'Exception handler', 'Error logger']],
            ['q' => 'How do you parse JSON?', 'c' => 'express.json() middleware', 'i' => ['JSON.parse()', 'app.parse()', 'body-parser']],
            ['q' => 'What is CORS middleware?', 'c' => 'cors() - allows cross-origin requests', 'i' => ['Cross-origin handler', 'Security middleware', 'Request filter']],
            ['q' => 'What are static files?', 'c' => 'CSS, JS, images served as-is', 'i' => ['Dynamic files', 'Generated files', 'Rendered files']],
            ['q' => 'How to serve static files?', 'c' => 'express.static(directory)', 'i' => ['app.files()', 'app.assets()', 'app.public()']],
            ['q' => 'What is template engine?', 'c' => 'EJS, Pug, Handlebars for dynamic HTML', 'i' => ['HTML template', 'CSS framework', 'JavaScript library']],
            ['q' => 'What is environment variables?', 'c' => 'Configuration values from .env file', 'i' => ['Global variables', 'Static values', 'Constants']],
            ['q' => 'How do you handle async operations?', 'c' => 'async/await or try-catch', 'i' => ['Callbacks', 'Promises only', 'Generators']],
        ]
    ],

    // 14. MongoDB & NoSQL
    [
        'title' => 'MongoDB & NoSQL',
        'description' => 'Work with NoSQL databases and MongoDB',
        'category' => 'Database',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is MongoDB?', 'c' => 'NoSQL document database', 'i' => ['A SQL database', 'A JSON library', 'A data format']],
            ['q' => 'What is NoSQL?', 'c' => 'Non-relational database model', 'i' => ['No SQL queries', 'Not structured', 'No relationships']],
            ['q' => 'What is a document?', 'c' => 'Single record in MongoDB (JSON-like)', 'i' => ['A file', 'A data object', 'A record']],
            ['q' => 'What is a collection?', 'c' => 'Group of documents (like table)', 'i' => ['A database', 'A set of data', 'A folder']],
            ['q' => 'What is BSON?', 'c' => 'Binary JSON format for MongoDB', 'i' => ['Binary Serialized Object', 'Byte String Object Notation', 'Basic Serialized Object']],
            ['q' => 'How do you create a database?', 'c' => 'Use database_name in MongoDB', 'i' => ['create database', 'new database', 'db.create()']],
            ['q' => 'How do you insert documents?', 'c' => 'insertOne() or insertMany()', 'i' => ['add()', 'create()', 'save()']],
            ['q' => 'How do you find documents?', 'c' => 'find() with query', 'i' => ['search()', 'query()', 'select()']],
            ['q' => 'What is ObjectId?', 'c' => 'Unique identifier for documents', 'i' => ['A number ID', 'A string ID', 'An auto-increment']],
            ['q' => 'How do you update documents?', 'c' => 'updateOne() or updateMany()', 'i' => ['modify()', 'change()', 'set()']],
            ['q' => 'What is $set operator?', 'c' => 'Sets field values in updates', 'i' => ['Replaces document', 'Deletes fields', 'Merges data']],
            ['q' => 'What is $push operator?', 'c' => 'Adds element to array field', 'i' => ['Replaces array', 'Removes element', 'Merges arrays']],
            ['q' => 'How do you delete documents?', 'c' => 'deleteOne() or deleteMany()', 'i' => ['remove()', 'destroy()', 'erase()']],
            ['q' => 'What is aggregation?', 'c' => 'Pipeline processing data in stages', 'i' => ['Joining collections', 'Grouping results', 'Sorting data']],
            ['q' => 'What are aggregation stages?', 'c' => '$match, $group, $sort, $project', 'i' => ['$filter, $map, $reduce', '$query, $select', 'filter, arrange, select']],
            ['q' => 'What is indexing in MongoDB?', 'c' => 'Speeds up query performance', 'i' => ['Organizing data', 'Sorting documents', 'Creating IDs']],
            ['q' => 'What is sharding?', 'c' => 'Distributing data across servers', 'i' => ['Backing up data', 'Replicating data', 'Fragmenting data']],
            ['q' => 'What is replication?', 'c' => 'Copying data across replica sets', 'i' => ['Distributing data', 'Backing up data', 'Securing data']],
            ['q' => 'What is validation?', 'c' => 'Schema validation for documents', 'i' => ['Type checking', 'Field validation', 'Data checking']],
            ['q' => 'What is transactions in MongoDB?', 'c' => 'ACID transactions across documents', 'i' => ['Event transactions', 'Field transactions', 'Document transactions']],
        ]
    ],

    // 15. DevOps & Docker
    [
        'title' => 'DevOps & Docker',
        'description' => 'Containerization and deployment with Docker',
        'category' => 'DevOps',
        'difficulty' => 'advanced',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is Docker?', 'c' => 'Containerization platform for applications', 'i' => ['A virtualization tool', 'A deployment service', 'A cloud platform']],
            ['q' => 'What is a container?', 'c' => 'Lightweight, isolated application environment', 'i' => ['A virtual machine', 'A folder', 'A package']],
            ['q' => 'What is an image?', 'c' => 'Blueprint for creating containers', 'i' => ['A running container', 'A file copy', 'A snapshot']],
            ['q' => 'What is Dockerfile?', 'c' => 'File defining image build steps', 'i' => ['Configuration file', 'Application code', 'Settings file']],
            ['q' => 'What is docker-compose?', 'c' => 'Tool for multi-container applications', 'i' => ['Docker hub', 'Container manager', 'Image builder']],
            ['q' => 'What is a service in docker-compose?', 'c' => 'Definition of container to create', 'i' => ['Running container', 'Container type', 'Container group']],
            ['q' => 'What is volume in Docker?', 'c' => 'Persistent storage between restarts', 'i' => ['Temporary storage', 'Cache storage', 'Network storage']],
            ['q' => 'What is port mapping?', 'c' => 'Mapping host port to container port', 'i' => ['Network routing', 'Port forwarding', 'Port binding']],
            ['q' => 'What is Docker registry?', 'c' => 'Repository storing Docker images', 'i' => ['Image builder', 'Container manager', 'Cloud service']],
            ['q' => 'What is Docker Hub?', 'c' => 'Public registry for Docker images', 'i' => ['Docker marketplace', 'Image builder', 'Container service']],
            ['q' => 'What is CI/CD?', 'c' => 'Continuous Integration/Deployment pipeline', 'i' => ['Continuous Inspection/Debug', 'Code Integration/Delivery', 'Continuous Index/Deploy']],
            ['q' => 'What is pipeline?', 'c' => 'Sequence of automated steps', 'i' => ['A workflow', 'A process', 'A script']],
            ['q' => 'What is Jenkins?', 'c' => 'Open-source CI/CD automation server', 'i' => ['A container platform', 'A deployment tool', 'A monitoring service']],
            ['q' => 'What is GitLab CI?', 'c' => 'CI/CD integrated with GitLab', 'i' => ['A CI tool', 'A deployment service', 'A testing platform']],
            ['q' => 'What is Kubernetes?', 'c' => 'Container orchestration platform', 'i' => ['Container management', 'Container deployment', 'Container monitoring']],
            ['q' => 'What is pod in Kubernetes?', 'c' => 'Smallest deployable Kubernetes unit', 'i' => ['Container type', 'Container group', 'Container cluster']],
            ['q' => 'What is load balancing?', 'c' => 'Distributing traffic across servers', 'i' => ['Server redundancy', 'Traffic management', 'Server clustering']],
            ['q' => 'What is logging?', 'c' => 'Recording application events', 'i' => ['Error handling', 'Debug tracking', 'Event recording']],
            ['q' => 'What is monitoring?', 'c' => 'Observing system health and performance', 'i' => ['Checking logs', 'Testing code', 'Deploying apps']],
            ['q' => 'What is alerting?', 'c' => 'Notifying on system issues', 'i' => ['Logging events', 'Monitoring services', 'Recording metrics']],
        ]
    ],

    // 16. Cloud Services (AWS)
    [
        'title' => 'Cloud Services (AWS)',
        'description' => 'Amazon Web Services fundamentals',
        'category' => 'Cloud',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is AWS?', 'c' => 'Amazon Web Services - cloud platform', 'i' => ['Amazon Web Software', 'Amazon Working System', 'Amazon Web Solutions']],
            ['q' => 'What is EC2?', 'c' => 'Elastic Cloud Compute - virtual servers', 'i' => ['Elastic Cloud Configuration', 'Elastic Cloud Computer', 'Elastic Cloud Container']],
            ['q' => 'What is S3?', 'c' => 'Simple Storage Service for objects', 'i' => ['Secure Storage Service', 'Simple Server Storage', 'Snapshot Storage Service']],
            ['q' => 'What is RDS?', 'c' => 'Relational Database Service', 'i' => ['Remote Database Service', 'Rapid Database Service', 'Resilient Database']],
            ['q' => 'What is Lambda?', 'c' => 'Serverless compute service', 'i' => ['A container service', 'A function library', 'A server framework']],
            ['q' => 'What is DynamoDB?', 'c' => 'NoSQL database service', 'i' => ['SQL database', 'Document database', 'Graph database']],
            ['q' => 'What is VPC?', 'c' => 'Virtual Private Cloud', 'i' => ['Virtual Private Computer', 'Virtual Processing Cloud', 'Virtual Private Container']],
            ['q' => 'What is IAM?', 'c' => 'Identity and Access Management', 'i' => ['Internet Access Manager', 'Integration Access Manager', 'Account Management']],
            ['q' => 'What is CloudFront?', 'c' => 'CDN service for content delivery', 'i' => ['Cloud storage', 'Cloud computing', 'Cloud database']],
            ['q' => 'What is SQS?', 'c' => 'Simple Queue Service for messages', 'i' => ['Simple Query Service', 'Storage Queue Service', 'Session Queue']],
            ['q' => 'What is SNS?', 'c' => 'Simple Notification Service', 'i' => ['Service Name System', 'Simple Network Security', 'Server Notification Service']],
            ['q' => 'What is CloudWatch?', 'c' => 'Monitoring and logging service', 'i' => ['Watch service', 'Monitoring tool', 'Analytics service']],
            ['q' => 'What is Elastic Beanstalk?', 'c' => 'App deployment and management', 'i' => ['Container orchestration', 'Database service', 'Storage service']],
            ['q' => 'What is auto-scaling?', 'c' => 'Automatic scaling based on demand', 'i' => ['Manual scaling', 'Load balancing', 'Server management']],
            ['q' => 'What is security group?', 'c' => 'Firewall rules for EC2', 'i' => ['Network security', 'Access control', 'Identity management']],
            ['q' => 'What is EBS?', 'c' => 'Elastic Block Store - persistent storage', 'i' => ['Elastic Backup Storage', 'Elastic Blob Storage', 'Elastic Buffer']],
            ['q' => 'What is availability zone?', 'c' => 'Isolated data center location', 'i' => ['Server region', 'Network zone', 'Storage area']],
            ['q' => 'What is region?', 'c' => 'Geographic area with multiple zones', 'i' => ['Server location', 'Data center', 'Network segment']],
            ['q' => 'What is AWS CLI?', 'c' => 'Command-line interface for AWS', 'i' => ['AWS configuration', 'AWS management', 'AWS tool']],
            ['q' => 'What is instance?', 'c' => 'Running EC2 virtual machine', 'i' => ['Computing resource', 'Server instance', 'Application instance']],
        ]
    ],

    // 17. Testing & QA
    [
        'title' => 'Testing & QA',
        'description' => 'Software testing strategies and tools',
        'category' => 'Testing',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is unit testing?', 'c' => 'Testing individual code units', 'i' => ['Testing whole application', 'Testing features', 'Testing integration']],
            ['q' => 'What is integration testing?', 'c' => 'Testing component interactions', 'i' => ['Testing individual units', 'Testing whole app', 'Testing modules']],
            ['q' => 'What is end-to-end testing?', 'c' => 'Testing complete user workflows', 'i' => ['Testing units', 'Testing modules', 'Testing features']],
            ['q' => 'What is Jest?', 'c' => 'JavaScript testing framework', 'i' => ['Testing library', 'Testing tool', 'Test runner']],
            ['q' => 'What is Mocha?', 'c' => 'JavaScript test framework', 'i' => ['Testing library', 'Assertion library', 'Test runner']],
            ['q' => 'What is Chai?', 'c' => 'Assertion library for testing', 'i' => ['Test runner', 'Test framework', 'Testing tool']],
            ['q' => 'What is Cypress?', 'c' => 'End-to-end testing framework', 'i' => ['Unit testing tool', 'Integration tool', 'API testing']],
            ['q' => 'What is Selenium?', 'c' => 'Web browser automation tool', 'i' => ['Testing framework', 'Testing library', 'Test runner']],
            ['q' => 'What is test coverage?', 'c' => 'Percentage of code executed by tests', 'i' => ['Number of tests', 'Test quality', 'Test count']],
            ['q' => 'What is mocking?', 'c' => 'Creating fake dependencies for tests', 'i' => ['Stubbing functions', 'Creating doubles', 'Simulating behavior']],
            ['q' => 'What is stubbing?', 'c' => 'Replacing functions with stubs', 'i' => ['Mocking dependencies', 'Creating doubles', 'Stubbing methods']],
            ['q' => 'What is spying?', 'c' => 'Tracking function calls', 'i' => ['Watching functions', 'Monitoring calls', 'Logging calls']],
            ['q' => 'What is test fixture?', 'c' => 'Setup and teardown for tests', 'i' => ['Test data', 'Test environment', 'Test configuration']],
            ['q' => 'What is assertion?', 'c' => 'Statement testing expected condition', 'i' => ['Error checking', 'Validation', 'Verification']],
            ['q' => 'What is regression testing?', 'c' => 'Testing after changes for bugs', 'i' => ['Testing new features', 'Testing old features', 'Retesting code']],
            ['q' => 'What is smoke testing?', 'c' => 'Basic functionality testing', 'i' => ['Performance testing', 'Load testing', 'Sanity check']],
            ['q' => 'What is load testing?', 'c' => 'Testing under high load', 'i' => ['Stress testing', 'Performance testing', 'Volume testing']],
            ['q' => 'What is performance testing?', 'c' => 'Testing speed and responsiveness', 'i' => ['Load testing', 'Stress testing', 'Efficiency testing']],
            ['q' => 'What is static testing?', 'c' => 'Code review without execution', 'i' => ['Code testing', 'Runtime testing', 'Behavior testing']],
            ['q' => 'What is dynamic testing?', 'c' => 'Testing by executing code', 'i' => ['Code review', 'Static analysis', 'Manual review']],
        ]
    ],

    // 18. Web Frameworks
    [
        'title' => 'Web Frameworks',
        'description' => 'Popular web development frameworks',
        'category' => 'Frameworks',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is Vue.js?', 'c' => 'Progressive JavaScript framework', 'i' => ['JavaScript library', 'Web server', 'Database']],
            ['q' => 'What is Angular?', 'c' => 'Full-featured web framework', 'i' => ['JavaScript library', 'Frontend tool', 'CSS framework']],
            ['q' => 'What is Next.js?', 'c' => 'React framework with SSR', 'i' => ['React library', 'Node framework', 'JavaScript tool']],
            ['q' => 'What is Svelte?', 'c' => 'Compiler-based UI framework', 'i' => ['JavaScript library', 'Frontend framework', 'DOM library']],
            ['q' => 'What is Nuxt.js?', 'c' => 'Vue framework with SSR', 'i' => ['Vue library', 'Node framework', 'JavaScript tool']],
            ['q' => 'What is Remix?', 'c' => 'Full-stack framework based on React', 'i' => ['React library', 'Node framework', 'Web framework']],
            ['q' => 'What is Astro?', 'c' => 'Static site generator framework', 'i' => ['JavaScript framework', 'React framework', 'CMS tool']],
            ['q' => 'What is Django?', 'c' => 'Python web framework', 'i' => ['JavaScript framework', 'Node framework', 'Web server']],
            ['q' => 'What is Flask?', 'c' => 'Lightweight Python framework', 'i' => ['Django alternative', 'Micro framework', 'Web tool']],
            ['q' => 'What is Fastapi?', 'c' => 'Modern Python API framework', 'i' => ['Web framework', 'Database tool', 'Testing tool']],
            ['q' => 'What is Ruby on Rails?', 'c' => 'Ruby web framework', 'i' => ['JavaScript framework', 'Node framework', 'Python tool']],
            ['q' => 'What is Sinatra?', 'c' => 'Lightweight Ruby framework', 'i' => ['Rails alternative', 'Micro framework', 'Web tool']],
            ['q' => 'What is Laravel?', 'c' => 'PHP web framework', 'i' => ['Python framework', 'JavaScript framework', 'Node tool']],
            ['q' => 'What is Symfony?', 'c' => 'Full-featured PHP framework', 'i' => ['Laravel alternative', 'CMS framework', 'Component library']],
            ['q' => 'What is Spring?', 'c' => 'Java enterprise framework', 'i' => ['Web framework', 'Database tool', 'Testing framework']],
            ['q' => 'What is Netty?', 'c' => 'Java async network framework', 'i' => ['Spring alternative', 'Web server', 'HTTP handler']],
            ['q' => 'What is .NET?', 'c' => 'Microsoft C# framework', 'i' => ['Web framework', 'JavaScript framework', 'Java tool']],
            ['q' => 'What is ASP.NET?', 'c' => '.NET web framework', 'i' => ['.NET library', 'Web tool', 'Server framework']],
            ['q' => 'What is MVC?', 'c' => 'Model-View-Controller pattern', 'i' => ['Design pattern', 'Architecture', 'Separation of concerns']],
            ['q' => 'What is MVVM?', 'c' => 'Model-View-ViewModel pattern', 'i' => ['MVC variant', 'Data binding', 'UI pattern']],
        ]
    ],

    // 19. Mobile Development
    [
        'title' => 'Mobile Development',
        'description' => 'Cross-platform mobile app development',
        'category' => 'Mobile',
        'difficulty' => 'intermediate',
        'duration' => 45,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is React Native?', 'c' => 'Cross-platform mobile framework', 'i' => ['Mobile library', 'iOS framework', 'Android tool']],
            ['q' => 'What is Flutter?', 'c' => 'Google mobile framework using Dart', 'i' => ['Mobile library', 'React framework', 'Web tool']],
            ['q' => 'What is Ionic?', 'c' => 'Mobile app framework using web tech', 'i' => ['Mobile library', 'Android framework', 'iOS tool']],
            ['q' => 'What is Cordova/PhoneGap?', 'c' => 'Hybrid mobile app wrapper', 'i' => ['Mobile framework', 'Web wrapper', 'Cross-platform tool']],
            ['q' => 'What is NativeScript?', 'c' => 'Direct native mobile framework', 'i' => ['Hybrid framework', 'Web wrapper', 'JavaScript tool']],
            ['q' => 'What is Swift?', 'c' => 'Apple iOS development language', 'i' => ['Programming language', 'Mobile framework', 'iOS tool']],
            ['q' => 'What is Kotlin?', 'c' => 'Modern Android language by Google', 'i' => ['Android tool', 'Java alternative', 'Mobile framework']],
            ['q' => 'What is Java for Android?', 'c' => 'Traditional Android development', 'i' => ['Primary language', 'Official language', 'Android framework']],
            ['q' => 'What is Jetpack Compose?', 'c' => 'Modern Android UI toolkit', 'i' => ['XML layouts', 'UI framework', 'Android library']],
            ['q' => 'What is SwiftUI?', 'c' => 'Modern iOS UI framework', 'i' => ['UIKit', 'UI library', 'iOS tool']],
            ['q' => 'What is Expo?', 'c' => 'React Native development platform', 'i' => ['Native library', 'Development tool', 'Framework wrapper']],
            ['q' => 'What is PWA?', 'c' => 'Progressive Web App technology', 'i' => ['Mobile app', 'Web framework', 'Native app']],
            ['q' => 'What is app manifest?', 'c' => 'Configuration file for PWA', 'i' => ['App configuration', 'Metadata file', 'Settings file']],
            ['q' => 'What is Service Worker in PWA?', 'c' => 'Offline capability for PWA', 'i' => ['Background worker', 'Cache handler', 'Sync agent']],
            ['q' => 'What is native module?', 'c' => 'Platform-specific code in apps', 'i' => ['Cross-platform code', 'JavaScript module', 'Library']],
            ['q' => 'What is emulator?', 'c' => 'Software simulating device', 'i' => ['Virtual device', 'Device simulator', 'Development tool']],
            ['q' => 'What is simulator?', 'c' => 'Mimicking real device behavior', 'i' => ['Emulator alternative', 'Virtual environment', 'Testing tool']],
            ['q' => 'What is APK?', 'c' => 'Android Package for distribution', 'i' => ['App Package', 'Installation format', 'Android binary']],
            ['q' => 'What is IPA?', 'c' => 'iOS App Package format', 'i' => ['App Package', 'iOS binary', 'Installation file']],
            ['q' => 'What is responsive design?', 'c' => 'Design adapting to screen sizes', 'i' => ['Mobile design', 'Flexible layout', 'Adaptive UI']],
        ]
    ],

    // 20. AI & Machine Learning
    [
        'title' => 'AI & Machine Learning',
        'description' => 'Introduction to AI and machine learning concepts',
        'category' => 'AI/ML',
        'difficulty' => 'advanced',
        'duration' => 50,
        'passing_score' => 70,
        'questions' => [
            ['q' => 'What is Machine Learning?', 'c' => 'Systems learning from data without explicit programming', 'i' => ['Artificial Intelligence', 'Deep Learning', 'Data Science']],
            ['q' => 'What is supervised learning?', 'c' => 'Learning with labeled training data', 'i' => ['Unlabeled learning', 'Reinforcement learning', 'Self-learning']],
            ['q' => 'What is unsupervised learning?', 'c' => 'Learning patterns in unlabeled data', 'i' => ['Supervised learning', 'Labeled learning', 'Reinforcement']],
            ['q' => 'What is reinforcement learning?', 'c' => 'Learning through rewards and penalties', 'i' => ['Supervised learning', 'Unsupervised learning', 'Self-learning']],
            ['q' => 'What is neural network?', 'c' => 'Network mimicking brain neurons', 'i' => ['Algorithm', 'Data structure', 'Learning model']],
            ['q' => 'What is deep learning?', 'c' => 'ML using multiple neural layers', 'i' => ['Machine learning', 'Neural networks', 'AI model']],
            ['q' => 'What is classification?', 'c' => 'Predicting category labels', 'i' => ['Grouping data', 'Sorting data', 'Categorizing features']],
            ['q' => 'What is regression?', 'c' => 'Predicting continuous values', 'i' => ['Classification', 'Clustering', 'Pattern finding']],
            ['q' => 'What is clustering?', 'c' => 'Grouping similar data points', 'i' => ['Classification', 'Regression', 'Feature selection']],
            ['q' => 'What is NLP?', 'c' => 'Natural Language Processing for text', 'i' => ['Speech processing', 'Image processing', 'Data processing']],
            ['q' => 'What is Computer Vision?', 'c' => 'Analyzing images and videos', 'i' => ['Image compression', 'Image editing', 'Video playback']],
            ['q' => 'What is CNN?', 'c' => 'Convolutional Neural Network for images', 'i' => ['Recurrent network', 'Feedforward network', 'Attention network']],
            ['q' => 'What is RNN?', 'c' => 'Recurrent Neural Network for sequences', 'i' => ['CNN', 'Feedforward', 'LSTM network']],
            ['q' => 'What is LSTM?', 'c' => 'Long Short-Term Memory networks', 'i' => ['RNN type', 'Sequence model', 'Memory network']],
            ['q' => 'What is GAN?', 'c' => 'Generative Adversarial Networks', 'i' => ['Discriminative model', 'Generative model', 'Hybrid model']],
            ['q' => 'What is transfer learning?', 'c' => 'Using pre-trained models for new tasks', 'i' => ['Fine-tuning', 'Domain adaptation', 'Learning technique']],
            ['q' => 'What is TensorFlow?', 'c' => 'Google ML library', 'i' => ['Keras', 'PyTorch', 'Scikit-learn']],
            ['q' => 'What is PyTorch?', 'c' => 'Facebook ML framework', 'i' => ['TensorFlow', 'Keras', 'Scikit-learn']],
            ['q' => 'What is Keras?', 'c' => 'High-level neural network API', 'i' => ['TensorFlow', 'PyTorch', 'MXNet']],
            ['q' => 'What is overfitting?', 'c' => 'Model performing well on training but poorly on test', 'i' => ['Underfitting', 'Proper fitting', 'Poor training']],
        ]
    ],
];

// Clear existing quizzes for this user (admin)
$connection->query("DELETE FROM quizzes WHERE user_id = 1");

$quiz_count = 0;
$question_count = 0;
$option_count = 0;

foreach ($quizzes as $quiz_data) {
    try {
        mysqli_begin_transaction($connection);
        
        // Insert quiz
        $quiz_id = insertAndGetId(
            "INSERT INTO quizzes (user_id, title, description, category, difficulty, duration, passing_score, status, is_ai_generated, total_questions)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [1, $quiz_data['title'], $quiz_data['description'], $quiz_data['category'], 
             $quiz_data['difficulty'], $quiz_data['duration'], $quiz_data['passing_score'], 'published', 0, count($quiz_data['questions'])],
            'issssiisii'
        );
        
        if (!$quiz_id) {
            throw new Exception('Failed to insert quiz');
        }
        
        $quiz_count++;
        
        // Insert questions and options
        foreach ($quiz_data['questions'] as $idx => $q) {
            $question_id = insertAndGetId(
                "INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num)
                 VALUES (?, ?, ?, ?, ?)",
                [$quiz_id, $q['q'], 'multiple_choice', 1, $idx + 1],
                'issii'
            );
            
            if (!$question_id) {
                throw new Exception('Failed to insert question');
            }
            
            $question_count++;
            
            // Insert options (1 correct + 3 incorrect)
            $options = array_merge([$q['c']], $q['i']);
            shuffle($options);
            
            foreach ($options as $opt_idx => $opt_text) {
                $is_correct = ($opt_text === $q['c']) ? 1 : 0;
                $result = executeStatement(
                    "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num)
                     VALUES (?, ?, ?, ?)",
                    [$question_id, $opt_text, $is_correct, $opt_idx + 1],
                    'isii'
                );
                
                if (!$result) {
                    throw new Exception('Failed to insert option');
                }
                
                $option_count++;
            }
        }
        
        mysqli_commit($connection);
        echo "✓ Quiz created: {$quiz_data['title']}\n";
        
    } catch (Exception $e) {
        mysqli_rollback($connection);
        echo "✗ Error creating {$quiz_data['title']}: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Summary ===\n";
echo "Quizzes created: $quiz_count\n";
echo "Questions created: $question_count\n";
echo "Options created: $option_count\n";
echo "\n✅ Database population complete!\n";
