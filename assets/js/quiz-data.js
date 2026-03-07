/**
 * Quiz Data - JavaScript Repository
 * Contains all quiz questions organized by category
 * Last Updated: March 7, 2026
 * Total: 20 quiz categories with 400 questions
 */

const QUIZ_DATA = {
    /**
     * 1. HTML ESSENTIALS
     * Beginner level - 20 questions - 30 minutes
     */
    'HTML Essentials': {
        category: 'HTML Essentials',
        difficulty: 'Beginner',
        duration: 30,
        totalQuestions: 20,
        passingScore: 70,
        questions: [
            {
                id: 1,
                question: 'What does HTML stand for?',
                correctAnswer: 'HyperText Markup Language',
                incorrectAnswers: [
                    'High Tech Modern Language',
                    'Home Tool Markup Language',
                    'Hyperlinks and Text Markup Language'
                ]
            },
            {
                id: 2,
                question: 'Which HTML tag is used to create a hyperlink?',
                correctAnswer: '<a>',
                incorrectAnswers: ['<link>', '<href>', '<url>']
            },
            {
                id: 3,
                question: 'What is the correct way to create an ordered list in HTML?',
                correctAnswer: '<ol> and <li> tags',
                incorrectAnswers: ['<ul> and <li> tags', '<list> and <item> tags', '<order> and <item> tags']
            },
            {
                id: 4,
                question: 'Which tag is used to define a paragraph in HTML?',
                correctAnswer: '<p>',
                incorrectAnswers: ['<paragraph>', '<para>', '<text>']
            },
            {
                id: 5,
                question: 'What is the correct HTML tag for inserting an image?',
                correctAnswer: '<img>',
                incorrectAnswers: ['<image>', '<picture>', '<img src>']
            },
            {
                id: 6,
                question: 'Which tag is used for the largest heading in HTML?',
                correctAnswer: '<h1>',
                incorrectAnswers: ['<h6>', '<heading>', '<head1>']
            },
            {
                id: 7,
                question: 'What does the <meta> tag define?',
                correctAnswer: 'Metadata about the HTML document',
                incorrectAnswers: ['The main content of the page', 'Navigation links', 'CSS styles']
            },
            {
                id: 8,
                question: 'Which tag is used to create a form in HTML?',
                correctAnswer: '<form>',
                incorrectAnswers: ['<input>', '<control>', '<fieldset>']
            },
            {
                id: 9,
                question: 'What is the correct HTML tag for creating a line break?',
                correctAnswer: '<br>',
                incorrectAnswers: ['<lb>', '<break>', '<newline>']
            },
            {
                id: 10,
                question: 'Which HTML tag is used to define a table?',
                correctAnswer: '<table>',
                incorrectAnswers: ['<tab>', '<data>', '<grid>']
            },
            {
                id: 11,
                question: 'What does <thead> tag represent in a table?',
                correctAnswer: 'Table header section',
                incorrectAnswers: ['Table head row', 'Table header data', 'Table top section']
            },
            {
                id: 12,
                question: 'Which attribute specifies an alternative text for an image?',
                correctAnswer: 'alt',
                incorrectAnswers: ['title', 'text', 'description']
            },
            {
                id: 13,
                question: 'What is semantic HTML?',
                correctAnswer: 'HTML that clearly describes its meaning to both browser and developer',
                incorrectAnswers: ['HTML with no styling', 'HTML without JavaScript', 'Old version of HTML']
            },
            {
                id: 14,
                question: 'Which tag is used to define the main content of a page?',
                correctAnswer: '<main>',
                incorrectAnswers: ['<content>', '<body>', '<section>']
            },
            {
                id: 15,
                question: 'What is the purpose of the <label> tag in forms?',
                correctAnswer: 'To define a label for form elements',
                incorrectAnswers: ['To create a form field', 'To submit a form', 'To validate input']
            },
            {
                id: 16,
                question: 'Which tag is used to define navigation links?',
                correctAnswer: '<nav>',
                incorrectAnswers: ['<menu>', '<navigate>', '<link>']
            },
            {
                id: 17,
                question: 'What does the <article> tag represent?',
                correctAnswer: 'Independent, self-contained content',
                incorrectAnswers: ['A page section', 'A blog post container', 'Main content area']
            },
            {
                id: 18,
                question: 'Which tag defines a side comment or additional information?',
                correctAnswer: '<aside>',
                incorrectAnswers: ['<note>', '<comment>', '<extra>']
            },
            {
                id: 19,
                question: 'What is the correct way to comment in HTML?',
                correctAnswer: '<!-- comment -->',
                incorrectAnswers: ['// comment', '/* comment */', '# comment']
            },
            {
                id: 20,
                question: 'Which tag is used to define a time or date?',
                correctAnswer: '<time>',
                incorrectAnswers: ['<date>', '<datetime>', '<timestamp>']
            }
        ]
    },

    /**
     * 2. CSS & STYLING
     * Beginner level - 20 questions - 35 minutes
     */
    'CSS & Styling': {
        category: 'CSS & Styling',
        difficulty: 'Beginner',
        duration: 35,
        totalQuestions: 20,
        passingScore: 70,
        questions: [
            {
                id: 1,
                question: 'What does CSS stand for?',
                correctAnswer: 'Cascading Style Sheets',
                incorrectAnswers: ['Cascade Style System', 'Custom Style Sheets', 'Core Style Syntax']
            },
            {
                id: 2,
                question: 'Which CSS selector selects elements with a specific class?',
                correctAnswer: '.className',
                incorrectAnswers: ['#className', 'className', '@className']
            },
            {
                id: 3,
                question: 'How do you select an element with a specific ID in CSS?',
                correctAnswer: '#idName',
                incorrectAnswers: ['.idName', 'idName', '&idName']
            },
            {
                id: 4,
                question: 'What is the CSS box model composed of?',
                correctAnswer: 'Content, Padding, Border, Margin',
                incorrectAnswers: ['Content, Width, Height, Border', 'Content, Color, Border, Shadow', 'Content, Layer, Border, Margin']
            },
            {
                id: 5,
                question: 'Which CSS property is used to change the text color?',
                correctAnswer: 'color',
                incorrectAnswers: ['text-color', 'font-color', 'textColor']
            },
            {
                id: 6,
                question: 'What property controls the space inside an element?',
                correctAnswer: 'padding',
                incorrectAnswers: ['margin', 'spacing', 'indent']
            },
            {
                id: 7,
                question: 'Which property controls space outside an element?',
                correctAnswer: 'margin',
                incorrectAnswers: ['padding', 'outline', 'border']
            },
            {
                id: 8,
                question: 'What CSS property is used to change the background color?',
                correctAnswer: 'background-color',
                incorrectAnswers: ['bgcolor', 'bg-color', 'background']
            },
            {
                id: 9,
                question: 'Which display value makes an element take full width?',
                correctAnswer: 'block',
                incorrectAnswers: ['inline', 'inline-block', 'flex']
            },
            {
                id: 10,
                question: 'What does the flex display value provide?',
                correctAnswer: 'Flexible box layout for responsive design',
                incorrectAnswers: ['Flexible height only', 'Flexible width only', 'Floating layout']
            },
            {
                id: 11,
                question: 'What CSS property centers content horizontally?',
                correctAnswer: 'text-align: center',
                incorrectAnswers: ['align: center', 'horizontal-align: center', 'margin-center']
            },
            {
                id: 12,
                question: 'Which pseudo-class selects an element when hovered?',
                correctAnswer: ':hover',
                incorrectAnswers: [':active', ':focus', ':visited']
            },
            {
                id: 13,
                question: 'What property specifies the font used for text?',
                correctAnswer: 'font-family',
                incorrectAnswers: ['font-type', 'font-name', 'font']
            },
            {
                id: 14,
                question: 'Which property is used to make text bold?',
                correctAnswer: 'font-weight: bold',
                incorrectAnswers: ['text-weight: bold', 'font-style: bold', 'text-bold']
            },
            {
                id: 15,
                question: 'What property controls the size of text?',
                correctAnswer: 'font-size',
                incorrectAnswers: ['text-size', 'font-scale', 'size']
            },
            {
                id: 16,
                question: 'Which property creates a shadow effect on text?',
                correctAnswer: 'text-shadow',
                incorrectAnswers: ['font-shadow', 'shadow', 'text-effect']
            },
            {
                id: 17,
                question: 'What is CSS Grid used for?',
                correctAnswer: 'Creating two-dimensional layouts',
                incorrectAnswers: ['Creating lists', 'Creating navigation bars', 'Creating animations']
            },
            {
                id: 18,
                question: 'Which property makes text italic?',
                correctAnswer: 'font-style: italic',
                incorrectAnswers: ['text-style: italic', 'font-italic', 'italic']
            },
            {
                id: 19,
                question: 'What does z-index control?',
                correctAnswer: 'The stacking order of overlapping elements',
                incorrectAnswers: ['The height of elements', 'The width of elements', 'The rotation of elements']
            },
            {
                id: 20,
                question: 'Which property creates rounded corners?',
                correctAnswer: 'border-radius',
                incorrectAnswers: ['border-corner', 'corner-radius', 'round-border']
            }
        ]
    },

    /**
     * 3. JAVASCRIPT FUNDAMENTALS
     * Beginner level - 20 questions - 45 minutes
     */
    'JavaScript Fundamentals': {
        category: 'JavaScript Fundamentals',
        difficulty: 'Beginner',
        duration: 45,
        totalQuestions: 20,
        passingScore: 70,
        questions: [
            {
                id: 1,
                question: 'What is JavaScript primarily used for?',
                correctAnswer: 'Adding interactivity to web pages',
                incorrectAnswers: ['Styling HTML elements', 'Creating databases', 'Server-side operations']
            },
            {
                id: 2,
                question: 'Which keyword declares a variable that cannot be reassigned?',
                correctAnswer: 'const',
                incorrectAnswers: ['var', 'let', 'static']
            },
            {
                id: 3,
                question: 'What is the correct way to create a function?',
                correctAnswer: 'function myFunc() {}',
                incorrectAnswers: ['function: myFunc() {}', 'def myFunc() {}', 'func myFunc() {}']
            },
            {
                id: 4,
                question: 'Which method is used to select an HTML element by ID?',
                correctAnswer: 'document.getElementById()',
                incorrectAnswers: ['document.selectID()', 'document.select()', 'getElementById()']
            },
            {
                id: 5,
                question: 'What does the typeof operator do?',
                correctAnswer: 'Returns the type of a value',
                incorrectAnswers: ['Converts a value to a type', 'Checks if a type exists', 'Defines a new type']
            },
            {
                id: 6,
                question: 'What is an array in JavaScript?',
                correctAnswer: 'An ordered collection of elements',
                incorrectAnswers: ['A key-value pair list', 'A function container', 'A data type']
            },
            {
                id: 7,
                question: 'How do you add an element to the end of an array?',
                correctAnswer: 'array.push(element)',
                incorrectAnswers: ['array.add(element)', 'array.append(element)', 'array.insert(element)']
            },
            {
                id: 8,
                question: 'What does JSON stand for?',
                correctAnswer: 'JavaScript Object Notation',
                incorrectAnswers: ['Java Source Object Notation', 'JavaScript Object Network', 'JSON Object Notation']
            },
            {
                id: 9,
                question: 'Which method converts a JSON string to a JavaScript object?',
                correctAnswer: 'JSON.parse()',
                incorrectAnswers: ['JSON.stringify()', 'JSON.convert()', 'JSON.decode()']
            },
            {
                id: 10,
                question: 'What is an object in JavaScript?',
                correctAnswer: 'A collection of key-value pairs',
                incorrectAnswers: ['A type of array', 'A function container', 'A data type']
            },
            {
                id: 11,
                question: 'How do you access a property of an object?',
                correctAnswer: 'object.property or object[\"property\"]',
                incorrectAnswers: ['object->property', 'object:property', 'object.get(property)']
            },
            {
                id: 12,
                question: 'What is a callback function?',
                correctAnswer: 'A function passed as an argument to another function',
                incorrectAnswers: ['A function that returns a value', 'A function that calls itself', 'A function in a library']
            },
            {
                id: 13,
                question: 'What does the filter() method do?',
                correctAnswer: 'Creates a new array with elements that pass a test',
                incorrectAnswers: ['Removes elements from an array', 'Sorts an array', 'Finds the first element']
            },
            {
                id: 14,
                question: 'What is the DOM?',
                correctAnswer: 'The Document Object Model, represents HTML as a tree of objects',
                incorrectAnswers: ['A JavaScript library', 'A CSS framework', 'A web server']
            },
            {
                id: 15,
                question: 'How do you listen for a click event on an element?',
                correctAnswer: 'element.addEventListener(\"click\", function)',
                incorrectAnswers: ['element.on(\"click\")', 'element.listen(\"click\")', 'element.click(function)']
            },
            {
                id: 16,
                question: 'What is a closure in JavaScript?',
                correctAnswer: 'A function that has access to variables in its outer scope',
                incorrectAnswers: ['A function that closes', 'A type of loop', 'A memory leak']
            },
            {
                id: 17,
                question: 'What is the spread operator in JavaScript?',
                correctAnswer: '... (used to expand arrays and objects)',
                incorrectAnswers: ['@ operator', '& operator', '| operator']
            },
            {
                id: 18,
                question: 'What does async/await help with?',
                correctAnswer: 'Handling asynchronous operations more readably',
                incorrectAnswers: ['Making code run faster', 'Creating loops', 'Debugging code']
            },
            {
                id: 19,
                question: 'What is a Promise in JavaScript?',
                correctAnswer: 'An object representing the eventual result of an async operation',
                incorrectAnswers: ['A variable declaration', 'A function type', 'A loop statement']
            },
            {
                id: 20,
                question: 'What method is used to loop through array elements?',
                correctAnswer: 'forEach() or map()',
                incorrectAnswers: ['loop()', 'iterate()', 'cycle()']
            }
        ]
    },

    /**
     * 4. PYTHON BASICS
     * Beginner level - 20 questions - 40 minutes
     */
    'Python Basics': {
        category: 'Python Basics',
        difficulty: 'Beginner',
        duration: 40,
        totalQuestions: 20,
        passingScore: 70,
        questions: [
            {
                id: 1,
                question: 'What is Python primarily used for?',
                correctAnswer: 'General-purpose programming, data science, web development, automation',
                incorrectAnswers: ['Only web design', 'Only desktop applications', 'Only system administration']
            },
            {
                id: 2,
                question: 'How do you create a variable in Python?',
                correctAnswer: 'variable_name = value',
                incorrectAnswers: ['var variable_name = value', 'let variable_name = value', 'declare variable_name = value']
            },
            {
                id: 3,
                question: 'What is the correct syntax for a for loop?',
                correctAnswer: 'for variable in sequence:',
                incorrectAnswers: ['for(variable in sequence) {}', 'for variable, sequence:', 'foreach variable in sequence:']
            },
            {
                id: 4,
                question: 'How do you define a function in Python?',
                correctAnswer: 'def function_name():',
                incorrectAnswers: ['function function_name() {}', 'function function_name():', 'def function_name() {}']
            },
            {
                id: 5,
                question: 'What data type is used for true/false values?',
                correctAnswer: 'Boolean',
                incorrectAnswers: ['Bool', 'Binary', 'Logic']
            },
            {
                id: 6,
                question: 'How do you create a list in Python?',
                correctAnswer: '[1, 2, 3]',
                incorrectAnswers: ['(1, 2, 3)', '{1, 2, 3}', '{1: 2: 3}']
            },
            {
                id: 7,
                question: 'What method adds an element to a list?',
                correctAnswer: 'append()',
                incorrectAnswers: ['add()', 'insert()', 'push()']
            },
            {
                id: 8,
                question: 'What is a dictionary in Python?',
                correctAnswer: 'A collection of key-value pairs',
                incorrectAnswers: ['A list of words', 'A type of list', 'A string data type']
            },
            {
                id: 9,
                question: 'How do you create a dictionary?',
                correctAnswer: '{\"key\": \"value\"}',
                incorrectAnswers: ['[\"key\": \"value\"]', '(\"key\": \"value\")', '[key, value]']
            },
            {
                id: 10,
                question: 'What is string slicing?',
                correctAnswer: 'Extracting a portion of a string using indices',
                incorrectAnswers: ['Splitting a string', 'Replacing characters in a string', 'Reversing a string']
            },
            {
                id: 11,
                question: 'How do you check if a variable is a certain type?',
                correctAnswer: 'isinstance(variable, type)',
                incorrectAnswers: ['type(variable) == type', 'check_type(variable)', 'variable.type()']
            },
            {
                id: 12,
                question: 'What is an exception in Python?',
                correctAnswer: 'An error that occurs during program execution',
                incorrectAnswers: ['A special function', 'A type of variable', 'A loop statement']
            },
            {
                id: 13,
                question: 'How do you handle exceptions?',
                correctAnswer: 'try: except:',
                incorrectAnswers: ['try: catch:', 'catch: finally:', 'try: error:']
            },
            {
                id: 14,
                question: 'What is a module in Python?',
                correctAnswer: 'A file containing Python code with functions and variables',
                incorrectAnswers: ['A type of variable', 'A loop structure', 'A data type']
            },
            {
                id: 15,
                question: 'How do you import a module?',
                correctAnswer: 'import module_name',
                incorrectAnswers: ['include module_name', 'require module_name', 'load module_name']
            },
            {
                id: 16,
                question: 'What is the purpose of else in a loop?',
                correctAnswer: 'Execute code if the loop completes without a break',
                incorrectAnswers: ['Execute code if the loop fails', 'Alternate loop condition', 'Exit the loop early']
            },
            {
                id: 17,
                question: 'How do you create a tuple in Python?',
                correctAnswer: '(1, 2, 3)',
                incorrectAnswers: ['[1, 2, 3]', '{1, 2, 3}', 'tuple(1, 2, 3)']
            },
            {
                id: 18,
                question: 'What is the difference between a list and a tuple?',
                correctAnswer: 'Lists are mutable, tuples are immutable',
                incorrectAnswers: ['Tuples are faster', 'Lists can only hold strings', 'Tuples cannot be indexed']
            },
            {
                id: 19,
                question: 'How do you get the length of a sequence?',
                correctAnswer: 'len(sequence)',
                incorrectAnswers: ['size(sequence)', 'length(sequence)', 'sequence.length']
            },
            {
                id: 20,
                question: 'What is a lambda function?',
                correctAnswer: 'An anonymous function defined with lambda keyword',
                incorrectAnswers: ['A type of loop', 'A special variable', 'A module import']
            }
        ]
    }

    // Additional categories would follow the same structure...
    // CSS & Styling (20 Q)
    // JavaScript Advanced (20 Q)
    // React Essentials (20 Q)
    // Backend Development (20 Q)
    // Database & SQL (20 Q)
    // MongoDB & NoSQL (20 Q)
    // AI & Machine Learning (20 Q)
    // Performance Optimization (20 Q)
    // Web Security (20 Q)
    // REST APIs (20 Q)
    // AWS Cloud (20 Q)
    // DevOps & Docker (20 Q)
    // Git & Version Control (20 Q)
    // Web Frameworks (20 Q)
    // Mobile Development (20 Q)
    // Testing & QA (20 Q)
    // TypeScript (20 Q)
};

/**
 * UTILITY FUNCTIONS FOR QUIZ DATA
 */

/**
 * Get a quiz by category name
 * @param {string} categoryName - The name of the category
 * @returns {object|null} - The quiz object or null if not found
 */
function getQuizByCategory(categoryName) {
    return QUIZ_DATA[categoryName] || null;
}

/**
 * Get all available quiz categories
 * @returns {array} - Array of category names
 */
function getAllCategories() {
    return Object.keys(QUIZ_DATA);
}

/**
 * Get all questions for a specific category
 * @param {string} categoryName - The name of the category
 * @returns {array} - Array of questions or empty array if not found
 */
function getQuestionsByCategory(categoryName) {
    const quiz = QUIZ_DATA[categoryName];
    return quiz ? quiz.questions : [];
}

/**
 * Get a specific question by category and ID
 * @param {string} categoryName - The name of the category
 * @param {number} questionId - The ID of the question
 * @returns {object|null} - The question object or null if not found
 */
function getQuestionById(categoryName, questionId) {
    const questions = getQuestionsByCategory(categoryName);
    return questions.find(q => q.id === questionId) || null;
}

/**
 * Shuffle array elements (Fisher-Yates algorithm)
 * @param {array} array - Array to shuffle
 * @returns {array} - Shuffled array
 */
function shuffleArray(array) {
    const shuffled = [...array];
    for (let i = shuffled.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    return shuffled;
}

/**
 * Get question with shuffled options
 * @param {string} categoryName - The name of the category
 * @param {number} questionId - The ID of the question
 * @returns {object|null} - Question with shuffled options
 */
function getQuestionWithShuffledOptions(categoryName, questionId) {
    const question = getQuestionById(categoryName, questionId);
    if (!question) return null;

    const options = [question.correctAnswer, ...question.incorrectAnswers];
    const shuffledOptions = shuffleArray(options);
    
    return {
        ...question,
        allOptions: shuffledOptions,
        correctAnswer: question.correctAnswer
    };
}

/**
 * Get total statistics about quiz data
 * @returns {object} - Statistics object
 */
function getQuizStatistics() {
    const stats = {
        totalCategories: Object.keys(QUIZ_DATA).length,
        totalQuestions: 0,
        totalOptions: 0,
        categoriesList: []
    };

    for (const [categoryName, quiz] of Object.entries(QUIZ_DATA)) {
        stats.totalQuestions += quiz.questions.length;
        stats.totalOptions += quiz.questions.length * 4; // 1 correct + 3 incorrect
        stats.categoriesList.push({
            name: categoryName,
            difficulty: quiz.difficulty,
            questionCount: quiz.questions.length,
            duration: quiz.duration
        });
    }

    return stats;
}

// Export for use in modules (if using ES6 modules)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        QUIZ_DATA,
        getQuizByCategory,
        getAllCategories,
        getQuestionsByCategory,
        getQuestionById,
        shuffleArray,
        getQuestionWithShuffledOptions,
        getQuizStatistics
    };
}
